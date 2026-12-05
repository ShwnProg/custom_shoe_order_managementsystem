// Local development only. Credentials stay in the child environment and private .env.
const fs = require("node:fs");
const path = require("node:path");
const crypto = require("node:crypto");
const { spawn, spawnSync, execFileSync } = require("node:child_process");
const { phpExecutable } = require("./php-server.cjs");
const root = path.resolve(__dirname, "..");
const folder = path.join(root, "storage", "stripe-cli");
const stateFile = path.join(folder, "listener-state.json");
const stopFile = path.join(folder, "listener-stop.json");
const EVENTS = [
  "payment_intent.succeeded",
  "payment_intent.payment_failed",
  "payment_intent.canceled",
  "payment_intent.processing",
  "checkout.session.completed",
  "checkout.session.async_payment_succeeded",
  "checkout.session.expired",
  "refund.created",
  "refund.updated",
  "refund.failed",
];
function configuration() {
  let c;
  try {
    c = JSON.parse(
      execFileSync(
        phpExecutable(),
        [
          "-r",
          "require 'autoload.php';echo json_encode(['key'=>(string)getenv('STRIPE_SECRET_KEY'),'mode'=>PaymentEnvironment::mode(),'environment'=>(string)getenv('APP_ENV'),'base'=>(string)getenv('STRIPE_RETURN_BASE_URL')]);",
        ],
        {
          cwd: root,
          encoding: "utf8",
          windowsHide: true,
          stdio: ["ignore", "pipe", "ignore"],
        },
      ),
    );
  } catch {
    throw new Error("Could not read the private Stripe configuration.");
  }
  if (
    c.mode !== "test" ||
    c.environment === "production" ||
    !c.key.startsWith("sk_test_")
  )
    throw new Error(
      "The local listener requires development mode and an existing Stripe test key. Live configuration was not changed.",
    );
  return c;
}
function executable() {
  const local = path.join(
    folder,
    process.platform === "win32" ? "stripe.exe" : "stripe",
  );
  if (fs.existsSync(local)) return local;
  if (
    process.env.STRIPE_CLI_BINARY &&
    fs.existsSync(process.env.STRIPE_CLI_BINARY)
  )
    return process.env.STRIPE_CLI_BINARY;
  const found = spawnSync(
    process.platform === "win32" ? "where.exe" : "which",
    ["stripe"],
    { encoding: "utf8", windowsHide: true },
  );
  if (found.status === 0) return found.stdout.trim().split(/\r?\n/)[0];
  throw new Error(
    "Install the official Stripe CLI, or set STRIPE_CLI_BINARY. See docs/STRIPE_SETUP.md.",
  );
}
function writeSecret(file, secret) {
  if (!/^whsec_[A-Za-z0-9]+$/.test(secret))
    throw new Error("Stripe did not provide a valid signing secret.");
  const original = fs.readFileSync(file, "utf8"),
    newline = original.includes("\r\n") ? "\r\n" : "\n";
  let replaced = false;
  const lines = original
    .split(/\r?\n/)
    .filter((line) => {
      if (!/^\s*STRIPE_WEBHOOK_SECRET\s*=/.test(line)) return true;
      if (replaced) return false;
      replaced = true;
      return true;
    })
    .map((line) =>
      /^\s*STRIPE_WEBHOOK_SECRET\s*=/.test(line)
        ? "STRIPE_WEBHOOK_SECRET=" + secret
        : line,
    );
  if (!replaced) {
    if (lines.at(-1) === "") lines.pop();
    lines.push("STRIPE_WEBHOOK_SECRET=" + secret, "");
  }
  const next = lines.join(newline);
  if (next === original) return false;
  const temporary = file + ".webhook-update";
  fs.writeFileSync(temporary, next, { mode: 0o600 });
  fs.renameSync(temporary, file);
  return true;
}
function targetUrl(base) {
  const url = new URL(
    (base || "http://localhost:8000").replace(/\/$/, "") +
      "/controllers/stripe_webhook.php",
  );
  if (
    !["http:", "https:"].includes(url.protocol) ||
    !["localhost", "127.0.0.1", "[::1]"].includes(url.hostname) ||
    url.username ||
    url.password ||
    url.search ||
    url.hash
  )
    throw new Error(
      "The local listener only forwards to this computer. Configure hosted webhooks in Stripe Workbench.",
    );
  return url.href;
}
function cliArgs() {
  return [
    "--config",
    path.join(folder, "config.toml"),
    "--device-name",
    "VELTRA-local",
  ];
}
function cliEnvironment(c) {
  return { ...process.env, STRIPE_API_KEY: c.key, STRIPE_NO_AUTO_UPDATE: "1" };
}
function readState() {
  try {
    return JSON.parse(fs.readFileSync(stateFile, "utf8"));
  } catch {
    return null;
  }
}
function alive(state) {
  if (
    !state ||
    state.phase === "stopped" ||
    Date.now() - Date.parse(state.heartbeat) >= 15000
  )
    return false;
  try {
    process.kill(state.pid, 0);
    return true;
  } catch (error) {
    return error.code === "EPERM";
  }
}
function publicState(state) {
  if (!state || !alive(state)) return { running: false };
  const { nonce, ...safe } = state;
  return { running: true, ...safe };
}
function obtainSecret(c) {
  const result = spawnSync(
    executable(),
    [...cliArgs(), "listen", "--print-secret"],
    {
      cwd: root,
      env: cliEnvironment(c),
      encoding: "utf8",
      windowsHide: true,
      timeout: 30000,
    },
  );
  const secret = (
    String(result.stdout || "") +
    "\n" +
    String(result.stderr || "")
  ).match(/whsec_[A-Za-z0-9]+/)?.[0];
  if (!secret)
    throw new Error(
      "Stripe could not authenticate the local listener. Verify the existing test key and network connection.",
    );
  writeSecret(path.join(root, ".env"), secret);
  return secret;
}
function daemon() {
  const c = configuration(),
    target = targetUrl(c.base),
    nonce = crypto.randomBytes(24).toString("hex");
  let child,
    stopping = false,
    reconnect,
    heartbeat,
    retry = 0;
  const state = {
    pid: process.pid,
    nonce,
    phase: "connecting",
    target,
    events: EVENTS,
    heartbeat: new Date().toISOString(),
    deliveries: 0,
  };
  const save = () => {
    state.heartbeat = new Date().toISOString();
    fs.writeFileSync(stateFile, JSON.stringify(state), { mode: 0o600 });
  };
  const stop = () => {
    stopping = true;
    clearInterval(heartbeat);
    clearTimeout(reconnect);
    if (child) child.kill();
    state.phase = "stopped";
    save();
    process.exit(0);
  };
  function connect() {
    if (stopping) return;
    state.phase = "connecting";
    save();
    child = spawn(
      executable(),
      [
        ...cliArgs(),
        "listen",
        "--events",
        EVENTS.join(","),
        "--forward-to",
        target,
      ],
      {
        cwd: root,
        env: cliEnvironment(c),
        windowsHide: true,
        stdio: ["ignore", "pipe", "pipe"],
      },
    );
    let buffer = "";
    const receive = (chunk) => {
      buffer = (buffer + chunk.toString()).replace(/\x1b\[[0-9;]*m/g, "");
      const lines = buffer.split(/[\r\n]/);
      buffer = lines.pop();
      for (const line of lines) {
        const secret = line.match(/whsec_[A-Za-z0-9]+/)?.[0];
        if (secret) {
          writeSecret(path.join(root, ".env"), secret);
          state.phase = "listening";
          retry = 0;
        }
        const delivery = line.match(/\[(\d{3})\]\s+POST\s+/);
        if (delivery) {
          state.lastDeliveryAt = new Date().toISOString();
          state.lastHttpStatus = Number(delivery[1]);
          state.deliveries++;
        }
        // Raw CLI output may contain a signing secret or account details; never persist it.
        if (secret || delivery) save();
      }
    };
    child.stdout.on("data", receive);
    child.stderr.on("data", receive);
    let scheduled = false;
    const restart = () => {
      if (stopping || scheduled) return;
      scheduled = true;
      state.phase = "reconnecting";
      save();
      reconnect = setTimeout(connect, Math.min(60000, 5000 * ++retry));
    };
    child.on("error", restart);
    child.on("exit", restart);
  }
  heartbeat = setInterval(() => {
    let requested;
    try {
      requested = JSON.parse(fs.readFileSync(stopFile, "utf8"));
    } catch {}
    if (requested?.nonce === nonce) stop();
    save();
  }, 2000);
  process.on("SIGTERM", stop);
  process.on("SIGINT", stop);
  connect();
}
async function main(command) {
  fs.mkdirSync(folder, { recursive: true });
  if (command === "status") {
    console.log(JSON.stringify(publicState(readState())));
    return;
  }
  if (command === "stop") {
    const state = readState();
    if (!state || !alive(state)) {
      console.log("No local Stripe listener is running.");
      return;
    }
    fs.writeFileSync(stopFile, JSON.stringify({ nonce: state.nonce }), {
      mode: 0o600,
    });
    for (let i = 0; i < 30; i++) {
      await new Promise((r) => setTimeout(r, 200));
      if (readState()?.phase === "stopped") {
        console.log("Local Stripe listener stopped.");
        return;
      }
    }
    throw new Error(
      "The listener did not acknowledge shutdown. Its process was not force-killed.",
    );
  }
  if (command === "run") {
    daemon();
    return;
  }
  if (!["start", "configure"].includes(command))
    throw new Error("Use start, status, stop or configure.");
  const prior = readState();
  if (
    command === "start" &&
    prior &&
    alive(prior) &&
    prior.phase !== "stopped"
  ) {
    console.log(JSON.stringify(publicState(prior)));
    return;
  }
  const c = configuration();
  targetUrl(c.base);
  obtainSecret(c);
  if (command === "configure") {
    console.log("Stripe test webhook signing secret configured privately.");
    return;
  }
  const child = spawn(process.execPath, [__filename, "run"], {
    cwd: root,
    windowsHide: true,
    detached: true,
    stdio: "ignore",
  });
  child.unref();
  for (let i = 0; i < 80; i++) {
    await new Promise((r) => setTimeout(r, 250));
    const state = readState();
    if (state?.pid === child.pid && state.phase === "listening") {
      console.log(JSON.stringify(publicState(state)));
      return;
    }
  }
  throw new Error(
    "The listener is starting or reconnecting. Run npm run webhooks:status to check it.",
  );
}
module.exports = { EVENTS, writeSecret, targetUrl, configuration, executable };
if (require.main === module)
  main(process.argv[2] || "start").catch((error) => {
    console.error(error.message);
    process.exitCode = 1;
  });
