const test = require("node:test"),
  assert = require("node:assert/strict"),
  fs = require("node:fs/promises"),
  path = require("node:path"),
  os = require("node:os"),
  net = require("node:net"),
  { execFileSync, spawn } = require("node:child_process");
const bin = "C:/Program Files/MySQL/MySQL Server 8.0/bin";
test(
  "migration and constraints in isolated MySQL 8 instance",
  { timeout: 120000 },
  async () => {
    const dir = await fs.mkdtemp(path.join(os.tmpdir(), "soleform-mysql-"));
    const probe = net.createServer();
    await new Promise((r) => probe.listen(0, "127.0.0.1", r));
    const port = probe.address().port;
    await new Promise((r) => probe.close(r));
    execFileSync(
      path.join(bin, "mysqld.exe"),
      [
        "--no-defaults",
        "--initialize-insecure",
        "--datadir=" + dir,
        "--console",
      ],
      { windowsHide: true, stdio: "pipe", timeout: 60000 },
    );
    const server = spawn(
      path.join(bin, "mysqld.exe"),
      [
        "--no-defaults",
        "--datadir=" + dir,
        "--port=" + port,
        "--bind-address=127.0.0.1",
        "--mysqlx=0",
        "--skip-log-bin",
        "--console",
      ],
      { windowsHide: true, stdio: "ignore" },
    );
    const args = [
      "--no-defaults",
      "--protocol=TCP",
      "--host=127.0.0.1",
      "--port=" + port,
      "--user=root",
      "--batch",
      "--skip-column-names",
    ];
    const query = (sql, db = false) =>
      execFileSync(
        path.join(bin, "mysql.exe"),
        [...args, ...(db ? ["soleform_test"] : [])],
        {
          input: sql,
          encoding: "utf8",
          windowsHide: true,
          stdio: ["pipe", "pipe", "pipe"],
          timeout: 10000,
        },
      );
    try {
      let connected = false;
      for (let i = 0; i < 100; i++) {
        try {
          query("SELECT 1;");
          connected = true;
          break;
        } catch {
          await new Promise((r) => setTimeout(r, 200));
        }
      }
      assert(connected, "temporary MySQL starts");
      query("CREATE DATABASE soleform_test;");
      query(
        "CREATE TABLE users(user_id INT PRIMARY KEY); INSERT INTO users VALUES(1); CREATE TABLE orders(order_id BIGINT PRIMARY KEY); INSERT INTO orders VALUES(1);",
        true,
      );
      query(await fs.readFile("database/schema.sql", "utf8"), true);
      query(
        await fs.readFile("database/migrations/003_customization.sql", "utf8"),
        true,
      );
      assert.equal(
        query("SELECT COUNT(*) FROM shoe_templates;", true).trim(),
        "1",
      );
      assert.equal(
        query("SELECT COUNT(*) FROM template_component_options;", true).trim(),
        "19",
      );
      assert.equal(query("SELECT COUNT(*) FROM products;", true).trim(), "6");
      query(
        "INSERT INTO saved_designs(id,template_id,user_id,name,configuration_version,size_value,quantity,configuration_json) VALUES('test-design',101,1,'Test',1,38,1,JSON_OBJECT('color','original'));",
        true,
      );
      query(
        "INSERT INTO saved_design_selections VALUES('test-design',101,1101,'color',1101101);",
        true,
      );
      assert.throws(
        () =>
          query(
            "UPDATE saved_design_selections SET component_option_id=1102101 WHERE saved_design_id='test-design';",
            true,
          ),
        /foreign key constraint fails/,
      );
      assert.throws(
        () =>
          query(
            "INSERT INTO saved_designs(id,template_id,user_id,name,configuration_version,configuration_json) VALUES('wrong-owner',101,999,'No owner',1,JSON_OBJECT());",
            true,
          ),
        /foreign key constraint fails/,
      );
      assert.throws(
        () =>
          query(
            "INSERT INTO saved_design_selections VALUES('test-design',101,1102,'finish',1102101);",
            true,
          ),
        /foreign key constraint fails/,
      );
      query(
        "INSERT INTO order_customizations(order_id,order_item_key,saved_design_id,template_id,configuration_version,configuration_snapshot,selection_labels_snapshot,pricing_snapshot,unit_price,quantity,line_total) VALUES(1,'custom-1','test-design',101,1,JSON_OBJECT('color','original'),JSON_ARRAY(),JSON_OBJECT('base',8200),8200,1,8200); UPDATE saved_designs SET configuration_json=JSON_OBJECT('color','changed') WHERE id='test-design';",
        true,
      );
      assert.equal(
        query(
          "SELECT JSON_UNQUOTE(JSON_EXTRACT(configuration_snapshot,'$.color')) FROM order_customizations;",
          true,
        ).trim(),
        "original",
      );
      query(
        await fs.readFile(
          "database/migrations/004_detailed_customization.sql",
          "utf8",
        ),
        true,
      );
      assert.equal(
        query("SELECT configuration_version FROM shoe_templates;", true).trim(),
        "2",
      );
      assert.equal(
        query("SELECT COUNT(*) FROM template_components;", true).trim(),
        "14",
      );
      assert.equal(
        query("SELECT COUNT(*) FROM template_component_options;", true).trim(),
        "135",
      );
      assert.equal(
        query(
          "SELECT COUNT(*) FROM customization_surface_assets;",
          true,
        ).trim(),
        "12",
      );
      assert.equal(
        query(
          "SELECT component_option_id FROM saved_design_selections WHERE saved_design_id='test-design';",
          true,
        ).trim(),
        "1101101",
      );
      query(
        "INSERT INTO saved_designs(id,template_id,user_id,name,configuration_version,configuration_json) VALUES('new-design',101,1,'Detailed',2,JSON_OBJECT()); INSERT INTO saved_design_selections VALUES('new-design',101,1201,'pattern',1201302);",
        true,
      );
      assert.throws(
        () =>
          query(
            "UPDATE saved_design_selections SET component_option_id=1202302 WHERE saved_design_id='new-design';",
            true,
          ),
        /foreign key constraint fails/,
      );
      assert.throws(
        () =>
          query(
            "UPDATE saved_design_selections SET kind='color' WHERE saved_design_id='new-design';",
            true,
          ),
        /foreign key constraint fails/,
      );
      assert.equal(
        query(
          "SELECT JSON_UNQUOTE(JSON_EXTRACT(configuration_snapshot,'$.color')) FROM order_customizations;",
          true,
        ).trim(),
        "original",
      );
      query(
        await fs.readFile(
          "database/migrations/005_customizer_palette.sql",
          "utf8",
        ),
        true,
      );
      assert.equal(
        query(
          "SELECT COUNT(*) FROM customization_options WHERE kind='color';",
          true,
        ).trim(),
        "25",
      );
      assert.equal(
        query("SELECT COUNT(*) FROM template_component_options;", true).trim(),
        "344",
      );
      query(
        "INSERT INTO saved_design_selections VALUES('new-design',101,1202,'color',1202125);",
        true,
      );
      query(
        await fs.readFile(
          "database/migrations/006_customizer_base_price.sql",
          "utf8",
        ),
        true,
      );
      query(
        await fs.readFile(
          "database/migrations/007_surface_layers_and_tones.sql",
          "utf8",
        ),
        true,
      );
      query(
        await fs.readFile(
          "database/migrations/008_template_pair_price.sql",
          "utf8",
        ),
        true,
      );
      query(
        await fs.readFile(
          "database/migrations/009_veltra_template_name.sql",
          "utf8",
        ),
        true,
      );
      query(
        await fs.readFile(
          "database/migrations/010_tongue_branding_lace_charms.sql",
          "utf8",
        ),
        true,
      );
      assert.equal(
        query(
          "SELECT surcharge FROM template_component_options WHERE id=3301;",
          true,
        ).trim(),
        "250.00",
      );
      assert.equal(
        query(
          "SELECT JSON_UNQUOTE(JSON_EXTRACT(attachment_mapping_json,'$.assetVersion')) FROM shoe_templates WHERE id=101;",
          true,
        ).trim(),
        "court-attachments-v1",
      );
      query(
        await fs.readFile(
          "database/migrations/011_transparent_branding_outer_eyelet_charms.sql",
          "utf8",
        ),
        true,
      );
      assert.equal(
        query(
          "SELECT JSON_UNQUOTE(JSON_EXTRACT(attachment_mapping_json,'$.assetVersion')) FROM shoe_templates WHERE id=101;",
          true,
        ).trim(),
        "court-attachments-v2",
      );
      assert.equal(
        query(
          "SELECT name FROM customization_options WHERE id=3201;",
          true,
        ).trim(),
        "Black",
      );
      assert.equal(
        query(
          "SELECT JSON_UNQUOTE(JSON_EXTRACT(properties,'$.attachmentType')) FROM customization_options WHERE id=3302;",
          true,
        ).trim(),
        "lace",
      );
      query(
        "INSERT INTO saved_design_selections(saved_design_id,template_id,component_id,kind,component_option_id) VALUES('new-design',101,1302,'charm_design',3301);",
        true,
      );
      assert.throws(
        () =>
          query(
            "UPDATE saved_design_selections SET component_option_id=3101 WHERE saved_design_id='new-design' AND component_id=1302;",
            true,
          ),
        /foreign key constraint/i,
      );
      assert.equal(
        query("SELECT name FROM shoe_templates WHERE id=101;", true).trim(),
        "VELTRA Court",
      );
      assert.equal(
        query("SELECT preview_path FROM shoe_templates;", true).trim(),
        "assets/models/white-court-pair-preview.png",
      );
      assert.equal(
        query("SELECT base_price FROM shoe_templates;", true).trim(),
        "2400.00",
      );
      assert.equal(
        query("SELECT appearance_version FROM shoe_templates;", true).trim(),
        "surface-v2",
      );
      assert.equal(
        query(
          "SELECT COUNT(*) FROM customization_surface_assets WHERE asset_version='surface-v2';",
          true,
        ).trim(),
        "12",
      );
      assert.equal(
        query(
          "SELECT appearance_version FROM saved_designs WHERE id='test-design';",
          true,
        ).trim(),
        "legacy-surface-v1",
      );
      query(
        "UPDATE saved_design_selections SET pattern_tone_mode='light' WHERE saved_design_id='new-design' AND kind='pattern';",
        true,
      );
      assert.throws(
        () =>
          query(
            "UPDATE saved_design_selections SET pattern_tone_mode='dark' WHERE saved_design_id='new-design' AND kind='color';",
            true,
          ),
        /Check constraint/,
      );
      assert.equal(
        query(
          "SELECT JSON_UNQUOTE(JSON_EXTRACT(configuration_snapshot,'$.color')) FROM order_customizations;",
          true,
        ).trim(),
        "original",
      );
      query("DELETE FROM saved_designs WHERE id='test-design';", true);
      assert.equal(
        query(
          "SELECT saved_design_id IS NULL FROM order_customizations;",
          true,
        ).trim(),
        "1",
      );
      console.log(
        "Isolated MySQL verified: ready catalog preserved; signed owner/order FKs; option compatibility; immutable historical snapshot.",
      );
    } finally {
      try {
        execFileSync(
          path.join(bin, "mysqladmin.exe"),
          [
            ...args.filter(
              (a) => !["--batch", "--skip-column-names"].includes(a),
            ),
            "shutdown",
          ],
          { windowsHide: true, stdio: "ignore", timeout: 10000 },
        );
      } catch {
        server.kill();
      }
      await new Promise((resolve) => {
        if (server.exitCode !== null) resolve();
        else server.once("exit", resolve);
      });
    }
  },
);
