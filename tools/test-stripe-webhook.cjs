// Explicit acceptance check: a real Stripe sandbox event, never live money or real orders.
const path = require("node:path");
const { spawn } = require("node:child_process");
const { fixture } = require("../tests/helpers/fixture.cjs");
const { configuration, executable } = require("./stripe-webhooks.cjs");
async function main() {
  if (!process.argv.includes("--stripe-test"))
    throw Error(
      "Use --stripe-test to authorize this isolated Stripe sandbox check.",
    );
  const c = configuration();
  let f, listener;
  try {
    f = await fixture();
    await new Promise((resolve, reject) => {
      const timeout = setTimeout(
        () => reject(Error("Sandbox event listener did not connect.")),
        30000,
      );
      listener = spawn(
        executable(),
        [
          "--config",
          path.resolve("storage/stripe-cli/config.toml"),
          "--device-name",
          "VELTRA-acceptance",
          "listen",
          "--events",
          "refund.created,refund.updated,refund.failed",
          "--forward-to",
          f.server.url + "/controllers/stripe_webhook.php",
        ],
        {
          env: {
            ...process.env,
            STRIPE_API_KEY: c.key,
            STRIPE_NO_AUTO_UPDATE: "1",
          },
          windowsHide: true,
          stdio: ["ignore", "pipe", "pipe"],
        },
      );
      const ready = (chunk) => {
        if (/whsec_[A-Za-z0-9]+/.test(chunk.toString())) {
          clearTimeout(timeout);
          resolve();
        }
      };
      listener.stdout.on("data", ready);
      listener.stderr.on("data", ready);
      listener.once("error", () => {
        clearTimeout(timeout);
        reject(Error("Could not start the sandbox listener."));
      });
      listener.once("exit", () => {
        clearTimeout(timeout);
        reject(Error("Sandbox listener exited before readiness."));
      });
    });
    const result = JSON.parse(
      f.run(
        "require 'autoload.php';require 'config/custom_requests.php';require 'config/ready_orders.php';require 'tests/stripe-webhook-sandbox.php';",
        { DB_NAME: f.database, STRIPE_SECRET_KEY: c.key },
      ),
    );
    let status;
    for (let attempt = 0; attempt < 40; attempt++) {
      status = JSON.parse(
        f.php(
          `$r=$conn->query('SELECT status,payment_id FROM refund_requests WHERE id=${result.request_id}')->fetch(PDO::FETCH_ASSOC);echo json_encode(['status'=>$r['status'],'verified_refunds'=>(int)$conn->query("SELECT COUNT(*) FROM admin_payments WHERE id=".(int)$r['payment_id']." AND status='verified' AND entry_kind='refund'")->fetchColumn()]);`,
        ),
      );
      if (status.status === "refunded") break;
      await new Promise((resolve) => setTimeout(resolve, 1000));
    }
    if (status.status !== "refunded" || status.verified_refunds !== 1)
      throw Error(
        "The actual sandbox webhook did not confirm the refund exactly once.",
      );
    console.log(
      JSON.stringify({
        external_stripe_delivery: true,
        automatic_refund_status: status.status,
        verified_refund_entries: status.verified_refunds,
        isolated_database: true,
        real_money: false,
      }),
    );
  } finally {
    if (listener && listener.exitCode === null) {
      const stopped = new Promise((resolve) => listener.once("exit", resolve));
      listener.kill();
      await stopped;
    }
    if (f) await f.close();
  }
}
main().catch(() => {
  console.error(
    "Stripe sandbox acceptance check failed. No live payments or real orders were changed. Check the private provider configuration and local listener.",
  );
  process.exitCode = 1;
});
