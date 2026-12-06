const test = require("node:test"),
  assert = require("node:assert/strict"),
  fs = require("node:fs");
const { fixture } = require("./helpers/fixture.cjs");
test(
  "refund requests enforce four journeys, roles, deadlines, inspections, safe provider retries and ledger limits",
  { timeout: 180000 },
  async () => {
    const f = await fixture();
    try {
      const { defaultDesign } = await import("../src/js/studio/state.js");
      const config = defaultDesign(101);
      config.size = 40;
      const result = JSON.parse(
        f.run(
          "require 'autoload.php';require 'config/custom_requests.php';require 'config/ready_orders.php';$conn->exec('USE '.getenv('FIXTURE_DB'));require 'tests/refund-workflow.php';",
          { REFUND_CONFIG: JSON.stringify(config) },
        ),
      );
      assert(result.checks >= 40);
      assert.equal(result.real_money, false);
      const admin = f.client(),
        customer = f.client(),
        staff = f.client();
      await f.login(admin);
      await f.login(customer, "customer");
      await f.login(staff, "other");
      for (const client of [admin, staff]) {
        const url =
          client === admin
            ? "/views/admin/customization-requests.php?view=returns"
            : "/views/staff/workspace.php?view=returns";
        const response = await client(url);
        const html = await response.text();
        assert.equal(response.status, 200);
        assert(!/Fatal error|Warning:|SQLSTATE/.test(html));
        assert(
          html.includes("Returns &amp; Refunds") ||
            html.includes("Returns &amp; refunds"),
        );
      }
      let html = await (
        await customer(
          "/views/customer/orders.php?ready=" + result.delivered[1],
        )
      ).text();
      assert(html.includes("Refunded"));
      assert(!html.includes("PRIVATE_INSPECTION"));
      assert(!/Fatal error|Warning:|SQLSTATE/.test(html));
      html = await (
        await customer("/views/customer/orders.php?ready=" + result.old[1])
      ).text();
      assert(html.includes("Standard return window ended"));
      const detail =
        "/views/admin/customization-requests.php?view=returns&refund=" +
        result.return_id;
      html = await (await admin(detail)).text();
      assert(html.includes("PRIVATE_INSPECTION"));
      assert(!/Fatal error|Warning:|SQLSTATE/.test(html));
      const photo = Number(
        f.php(
          `echo $conn->query("SELECT id FROM refund_request_images WHERE request_id=${result.return_id} AND phase='inspection' LIMIT 1")->fetchColumn();`,
        ),
      );
      const deniedPhoto = await customer(
        "/controllers/refund_image.php?id=" + photo,
      );
      assert.equal(
        deniedPhoto.status,
        404,
        "private inspection: " +
          deniedPhoto.headers.get("content-type") +
          " / " +
          f.php(
            `echo json_encode($conn->query("SELECT id,phase FROM refund_request_images WHERE id=${photo}")->fetch(PDO::FETCH_ASSOC));`,
          ),
      );
      assert.equal(
        (await staff("/controllers/refund_image.php?id=" + photo)).status,
        200,
      );
      assert.equal(
        (
          await customer("/controllers/refund_request.php", {
            method: "POST",
            body: new URLSearchParams({ csrf_token: "bad", action: "submit" }),
          })
        ).status,
        403,
      );
      assert.equal(
        (await customer("/views/admin/customization-requests.php?view=returns"))
          .status,
        403,
      );
      // Submit real multipart forms through the public controllers; never call a real provider.
      const order = result.http_order[1],
        customerPath = "/views/customer/orders.php?ready=" + order;
      html = await (await customer(customerPath)).text();
      assert(html.includes("Request return/refund"));
      const key = html.match(
        /name="submission_key" value="([a-f0-9]{32})"/,
      )?.[1];
      assert(key);
      const upload = new FormData();
      for (const [k, v] of Object.entries({
        csrf_token: f.token(html),
        action: "submit",
        order_kind: "ready",
        order_id: String(order),
        submission_key: key,
        reason: "defective",
        description: "Visible stitching defect",
      }))
        upload.set(k, v);
      upload.append(
        "photos[]",
        new Blob(
          [fs.readFileSync("assets/models/white-court-pair-preview.png")],
          { type: "image/png" },
        ),
        "defect.png",
      );
      let response = await customer("/controllers/refund_request.php", {
        method: "POST",
        body: upload,
      });
      assert.equal(response.status, 303);
      const id = Number(
        f.php(
          `echo $conn->query("SELECT id FROM refund_requests WHERE order_kind='ready' AND order_id=${order}")->fetchColumn();`,
        ),
      );
      assert(id > 0);
      const dashboardPath='/views/staff/workspace.php?view=dashboard';
      const dashboardRequestLink='view=returns&amp;refund='+id+'"';
      const dashboardHasRequest=page=>(page.match(/<ul class="staff-refund-list">([\s\S]*?)<\/ul>/)?.[1]||'').includes(dashboardRequestLink);
      html=await(await staff(dashboardPath)).text();
      assert(html.includes('Open refunds'));
      assert(html.includes('id="staff-refunds-title"'));
      assert(dashboardHasRequest(html),'a refund on a completed order appears on Staff dashboard');
      assert(!/Fatal error|Warning:|SQLSTATE/.test(html));
      const otherStaff=f.client();await f.login(otherStaff,'returns');
      assert(!dashboardHasRequest(await(await otherStaff(dashboardPath)).text()),'another Staff member cannot see this refund');
      const adminPath =
          "/views/admin/customization-requests.php?view=returns&refund=" + id,
        staffPath = "/views/staff/workspace.php?view=returns&refund=" + id;
      const version = () =>
        f.php(
          `echo $conn->query("SELECT version FROM refund_requests WHERE id=${id}")->fetchColumn();`,
        );
      const post = async (client, action, values = {}) => {
        const page = await (
          await client(client === admin ? adminPath : staffPath)
        ).text();
        return client("/controllers/refund_request.php", {
          method: "POST",
          body: new URLSearchParams({
            csrf_token: f.token(page),
            refund_id: String(id),
            version: version(),
            action,
            ...values,
          }),
        });
      };
      assert.equal(
        (
          await post(staff, "approve_return", {
            decision: "Please return for inspection.",
            assignee: "3",
            return_instructions: "Return to the test shop.",
          })
        ).status,
        303,
      );
      html = await (await staff(staffPath)).text();
      assert(html.includes("Confirm return received"));
      assert(!html.includes("Save decision"));
      assert.equal((await post(staff, "receive")).status, 303);
      html = await (await staff(staffPath)).text();
      assert(html.includes('aria-current="step"') && html.includes('Save inspection'));
      assert(!html.includes('Save decision'),'decision stays hidden until the inspection is saved');
      const beforeInspection=version();
      await post(staff, 'reject', {decision:'Premature rejection'});
      assert.equal(version(),beforeInspection,'the server blocks a decision before inspection');
      const inspection = new FormData();
      for (const [k, v] of Object.entries({
        csrf_token: f.token(html),
        refund_id: String(id),
        version: version(),
        action: "inspect",
        inspection: "Stitching defect confirmed.",
      }))
        inspection.set(k, v);
      inspection.append(
        "photos[]",
        new Blob(
          [fs.readFileSync("assets/models/white-court-pair-preview.png")],
          { type: "image/png" },
        ),
        "inspection.png",
      );
      assert.equal(
        (
          await staff("/controllers/refund_request.php", {
            method: "POST",
            body: inspection,
          })
        ).status,
        303,
      );
      html=await(await staff(staffPath)).text();
      assert(html.includes('Inspection complete') && html.includes('Save decision'));
      assert(!html.includes('Save inspection'),'inspection form is replaced by the decision');
      const afterInspection=version();
      inspection.set('version',afterInspection);
      await staff('/controllers/refund_request.php',{method:'POST',body:inspection});
      assert.equal(version(),afterInspection,'repeated inspection does not overwrite saved evidence');
      assert.equal(
        (
          await post(staff, "approve_refund", {
            amount: "100",
            decision: "Refund approved following inspection.",
          })
        ).status,
        303,
      );
      assert.equal(
        (
          await post(staff, "cod_paid", {
            method: "bank",
            payment_date: new Date().toISOString().slice(0, 10),
            reference: "HTTP-COD-REFUND",
            external_completed: "1",
          })
        ).status,
        303,
      );
      html = await (await customer(customerPath)).text();
      assert(html.includes("Refunded"));
      assert(!/Fatal error|Warning:|SQLSTATE/.test(html));
      assert.equal(
        f.php(
          `echo (new AdminOperations($conn))->totals('ready',${order})['refunded'];`,
        ),
        "10000",
      );
      html=await(await staff(dashboardPath)).text();
      assert(!dashboardHasRequest(html),'settled refunds leave the open dashboard queue');
      f.php("$conn->exec(\"UPDATE refund_requests SET status='rejected' WHERE status NOT IN ('refunded','rejected')\");");
      html=await(await staff(dashboardPath)).text();
      assert(html.includes('No open refund requests'));assert(!html.includes('id="staff-refunds-title"'));
    } finally {
      await f.close();
    }
  },
);
