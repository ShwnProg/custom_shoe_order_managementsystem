const net = require("node:net");
const path = require("node:path");
const fs = require("node:fs");
const { spawn } = require("node:child_process");

function phpExecutable() {
  const windowsPhp = path.join(
    process.env.ProgramFiles || "C:/Program Files",
    "php/php.exe",
  );
  return (
    process.env.PHP_BINARY || (fs.existsSync(windowsPhp) ? windowsPhp : "php")
  );
}

// Development/test server only. Never bypasses the application's auth guards.
async function startPhpServer(
  root = process.cwd(),
  { basePath = "", env = {} } = {},
) {
  const probe = net.createServer();
  await new Promise((resolve, reject) => {
    probe.once("error", reject);
    probe.listen(0, "127.0.0.1", resolve);
  });
  const port = probe.address().port;
  await new Promise((resolve) => probe.close(resolve));
  const childEnv = { ...process.env, ...env };
  for (const [name, value] of Object.entries(childEnv)) {
    if (value === undefined) delete childEnv[name];
  }
  const child = spawn(
    phpExecutable(),
    ["-S", `127.0.0.1:${port}`, "-t", root, path.join(root, "tools/dev-router.php")],
    {
      cwd: root,
      env: childEnv,
      windowsHide: true,
      stdio: ["ignore", "ignore", "pipe"],
    },
  );
  let startupError;
  child.on("error", (error) => {
    startupError = error;
  });
  child.stderr.on("data", () => {});
  const url = `http://127.0.0.1:${port}${basePath.replace(/\/$/, "")}`;
  const close = async () => {
    if (!child.pid || child.exitCode !== null || child.signalCode !== null)
      return;
    const exited = new Promise((resolve) => child.once("exit", resolve));
    child.kill();
    await exited;
  };
  try {
    for (let attempt = 0; attempt < 100; attempt++) {
      if (startupError) throw startupError;
      if (child.exitCode !== null)
        throw new Error("PHP development server exited during startup.");
      try {
        const response = await fetch(url + "/index.php", {
          signal: AbortSignal.timeout(1000),
        });
        await response.arrayBuffer();
        if (response.ok) return { url, close };
      } catch {}
      await new Promise((resolve) => setTimeout(resolve, 100));
    }
    throw new Error(
      "PHP server did not become ready. Set PHP_BINARY to your PHP executable.",
    );
  } catch (error) {
    await close();
    throw error;
  }
}

module.exports = { startPhpServer, phpExecutable };
