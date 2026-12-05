const test = require("node:test"),
  assert = require("node:assert/strict"),
  fs = require("node:fs"),
  vm = require("node:vm");
const { parseHTML } = require("linkedom");
const source = fs.readFileSync("src/js/refunds.js", "utf8");
function page() {
  const { window } = parseHTML(
    '<html><body><form class="refund-form" data-refund-review><select name="action" data-refund-action><option value="approve_return">Return</option></select><div data-refund-for="approve_return"><input name="assignee"></div><div data-refund-for="approve_refund"><input name="amount"></div><input type="file" name="photos[]"><button name="action" value="approve_return">Save decision</button></form></body></html>',
  );
  const select = window.document.querySelector("select");
  Object.defineProperty(select, "value", {
    value: "approve_return",
    writable: true,
  });
  vm.runInNewContext(source, { document: window.document, window });
  return window;
}
test("refund review shows only relevant fields and retains native form controls", () => {
  const w = page(),
    d = w.document,
    select = d.querySelector("select");
  assert.equal(d.querySelector('[name="assignee"]').disabled, false);
  assert.equal(d.querySelector('[name="amount"]').disabled, true);
  select.value = "approve_refund";
  select.dispatchEvent(new w.Event("change", { bubbles: true }));
  assert.equal(d.querySelector('[name="assignee"]').disabled, true);
  assert.equal(d.querySelector('[name="amount"]').disabled, false);
});
test("refund form preserves the submit action, prevents double submissions and recovers on Back", () => {
  const w = page(),
    d = w.document,
    form = d.querySelector("form"),
    button = d.querySelector("button");
  const submit = () => {
    const e = new w.Event("submit", { bubbles: true, cancelable: true });
    Object.defineProperty(e, "submitter", { value: button });
    form.dispatchEvent(e);
    return e;
  };
  assert.equal(submit().defaultPrevented, false);
  assert.equal(button.disabled, true);
  assert.equal(
    d.querySelector("[data-refund-submitter]").value,
    "approve_return",
  );
  assert.equal(submit().defaultPrevented, true);
  assert.equal(d.querySelectorAll("[data-refund-submitter]").length, 1);
  w.dispatchEvent(new w.Event("pageshow"));
  assert.equal(button.disabled, false);
  assert.equal(button.textContent, "Save decision");
  assert.equal(d.querySelector("[data-refund-submitter]"), null);
});
test("refund photos explain count and size limits before submission", () => {
  const w = page(),
    input = w.document.querySelector('[type="file"]');
  let message = "";
  input.setCustomValidity = (value) => {
    message = value;
  };
  Object.defineProperty(input, "files", {
    value: [{ size: 3 * 1024 * 1024 }],
    writable: true,
  });
  input.dispatchEvent(new w.Event("change", { bubbles: true }));
  assert(message.includes("2 MB"));
  input.files = Array.from({ length: 4 }, () => ({ size: 100 }));
  input.dispatchEvent(new w.Event("change", { bubbles: true }));
  assert(message.includes("three"));
  input.files = [{ size: 100 }];
  input.dispatchEvent(new w.Event("change", { bubbles: true }));
  assert.equal(message, "");
});
