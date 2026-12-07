const test = require('node:test');
const assert = require('node:assert/strict');
const { fixture } = require('./helpers/fixture.cjs');

test('Activity Log records Admin and Staff sign-in, sign-out, and timeout sessions without logging Customers', { timeout: 120000 }, async () => {
    const f = await fixture();
    try {
        // Seed a Staff account
        f.php(`$q=$conn->prepare("INSERT INTO users(firstname,lastname,email,password,contact,birthdate,role,active) VALUES('Staff','Member','staff@example.test',?,'09123456780','2000-01-01','staff',1)");$q->execute([password_hash(getenv('FIXTURE_PASSWORD'),PASSWORD_DEFAULT)]);`);

        // 1. Admin logs in and logs out
        const admin = f.client();
        let r = await f.login(admin, 'admin');
        assert.equal(r.status, 200);
        assert((await r.json()).success === true);

        r = await admin('/views/admin/customization-requests.php?view=dashboard');
        assert.equal(r.status, 200);
        const adminCsrf = f.token(await r.text());

        r = await admin('/controllers/logout.php', {
            method: 'POST',
            body: new URLSearchParams({ csrf_token: adminCsrf }),
        });
        assert.equal(r.status, 302);

        // 2. Staff logs in and logs out
        const staff = f.client();
        r = await f.login(staff, 'staff');
        assert.equal(r.status, 200);
        assert((await r.json()).success === true);

        r = await staff('/views/staff/workspace.php');
        assert.equal(r.status, 200);
        const staffCsrf = f.token(await r.text());

        r = await staff('/controllers/logout.php', {
            method: 'POST',
            body: new URLSearchParams({ csrf_token: staffCsrf }),
        });
        assert.equal(r.status, 302);

        // 3. Customer logs in and logs out (must NOT be recorded in admin_audit)
        const customer = f.client();
        r = await f.login(customer, 'customer');
        assert.equal(r.status, 200);
        assert((await r.json()).success === true);

        r = await customer('/views/customer/orders.php');
        assert.equal(r.status, 200);
        const customerCsrf = f.token(await r.text());

        r = await customer('/controllers/logout.php', {
            method: 'POST',
            body: new URLSearchParams({ csrf_token: customerCsrf }),
        });
        assert.equal(r.status, 302);

        // 4. Expired Admin session logs Session expired
        assert.equal(
            f.php("auth_session_start();$_SESSION=['loggedin'=>true,'user_id'=>1,'session_version'=>1,'auth_started'=>time()-2000,'auth_last_seen'=>time()-1900];echo authenticated_user($conn)===null?'expired':'active';"),
            'expired'
        );

        // Verify recorded session rows in admin_audit
        const rows = JSON.parse(
            f.php(`echo json_encode($conn->query("SELECT a.actor_id,a.order_kind,a.order_id,a.action,a.after_data,u.role FROM admin_audit a LEFT JOIN users u ON u.user_id=a.actor_id WHERE a.order_kind='session' ORDER BY a.id ASC")->fetchAll(PDO::FETCH_ASSOC));`)
        );

        assert.equal(rows.length, 5, 'Expected 5 session events: admin in/out, staff in/out, admin expired');
        assert.deepEqual(
            rows.map(row => [row.role, row.action]),
            [
                ['admin', 'Signed in'],
                ['admin', 'Signed out'],
                ['staff', 'Signed in'],
                ['staff', 'Signed out'],
                ['admin', 'Session expired'],
            ]
        );
        assert.equal(JSON.parse(rows[0].after_data).sign_in_method, 'email');
        assert.equal(JSON.parse(rows[1].after_data).sign_out_reason, 'manual');
        assert.equal(JSON.parse(rows[2].after_data).sign_in_method, 'email');
        assert.equal(JSON.parse(rows[3].after_data).sign_out_reason, 'manual');
        assert.equal(JSON.parse(rows[4].after_data).sign_out_reason, 'inactivity_timeout');

        // 5. Log Admin back in and inspect Activity Log HTML
        const adminVerify = f.client();
        r = await f.login(adminVerify, 'admin');
        assert.equal(r.status, 200);

        r = await adminVerify('/views/admin/customization-requests.php?view=audit');
        assert.equal(r.status, 200);
        const html = await r.text();
        assert(!/Fatal error|Warning:|Notice:|SQLSTATE/.test(html), 'No PHP errors on Activity Log');
        assert(html.includes('data-audit-cat="sessions"'), 'Sessions filter button exists');
        assert(html.includes('data-audit-category="sessions"'), 'Session rows tagged with sessions category');
        assert(html.includes('Admin session'), 'Admin session label rendered');
        assert(html.includes('Staff session'), 'Staff session label rendered');
        assert(html.includes('Signed in'), 'Signed in action rendered');
        assert(html.includes('Signed out'), 'Signed out action rendered');
        assert(html.includes('Session expired'), 'Session expired action rendered');
        assert(html.includes('Email &amp; password'), 'Human-readable login method rendered');
        assert(html.includes('Manual sign-out'), 'Human-readable logout reason rendered');
    } finally {
        await f.close();
    }
});
