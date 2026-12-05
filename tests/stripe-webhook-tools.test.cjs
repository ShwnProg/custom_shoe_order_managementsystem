const test = require("node:test"),
  assert = require("node:assert/strict"),
  fs = require("node:fs"),
  path = require("node:path"),
  os = require("node:os");
const {
  EVENTS,
  writeSecret,
  targetUrl,
} = require("../tools/stripe-webhooks.cjs");
test("webhook configuration preserves other settings and keeps one signing-secret value", () => {
  const folder = fs.mkdtempSync(path.join(os.tmpdir(), "veltra-webhook-")),
    file = path.join(folder, ".env");
  try {
    fs.writeFileSync(
      file,
      "# Private settings\r\nAPP_ENV=development\r\nSTRIPE_SECRET_KEY=sk_test_fixture\r\nSTRIPE_WEBHOOK_SECRET=old\r\nSTRIPE_WEBHOOK_SECRET=duplicate\r\n",
    );
    assert.equal(writeSecret(file, "whsec_fixtureSigningKey"), true);
    const updated = fs.readFileSync(file, "utf8");
    assert(updated.includes("STRIPE_SECRET_KEY=sk_test_fixture\r\n"));
    assert.equal((updated.match(/^STRIPE_WEBHOOK_SECRET=/gm) || []).length, 1);
    assert.equal(writeSecret(file, "whsec_fixtureSigningKey"), false);
    assert.throws(() => writeSecret(file, "invalid\nINJECTED=value"));
    assert.equal(fs.readFileSync(file, "utf8"), updated);
  } finally {
    fs.unlinkSync(file);
    fs.rmdirSync(folder);
  }
});
test("local webhook forwarding refuses public destinations and includes all payment/refund events", () => {
  assert.equal(
    targetUrl(""),
    "http://localhost:8000/controllers/stripe_webhook.php",
  );
  assert.equal(
    targetUrl("http://127.0.0.1:8080/veltra"),
    "http://127.0.0.1:8080/veltra/controllers/stripe_webhook.php",
  );
  for (const input of [
    "https://example.com",
    "file:///tmp/example",
    "http://user:pass@localhost:8000",
  ])
    assert.throws(() => targetUrl(input));
  for (const event of [
    "refund.created",
    "refund.updated",
    "refund.failed",
    "checkout.session.async_payment_succeeded",
    "payment_intent.succeeded",
  ])
    assert(EVENTS.includes(event));
});
