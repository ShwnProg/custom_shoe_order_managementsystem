const test = require('node:test');
const assert = require('node:assert/strict');
const { fixture } = require('./helpers/fixture.cjs');

test('staff task list and order details show order placed date and task assignment date across assign, admin-first assign, reassign, and migration backfill', { timeout: 120000 }, async () => {
    const f = await fixture();
    try {
        const seeded = JSON.parse(f.php(`
            $conn->exec("UPDATE users SET role='staff', active=1 WHERE user_id=3");
            $conn->exec("INSERT INTO users(firstname,lastname,email,password,contact,birthdate,role,active)
                SELECT 'Second','Staff','second@example.test',password,contact,birthdate,'staff',1 FROM users WHERE user_id=3");
            $secondStaffId = (int)$conn->lastInsertId();

            $ops = new AdminOperations($conn);
            $wf = new DeliveryWorkflow($conn);

            // 1. Ready-to-wear order placed on Nov 18, 2026 and assigned directly to Staff A (user_id=3)
            $readyId = (new ReadyPairOrders($conn))->createLines(
                2,
                [10036 => 1],
                [10036 => '820000'],
                [
                    'checkout_key' => bin2hex(random_bytes(16)),
                    'payment_method' => 'cod',
                    'delivery_centavos' => '12500',
                    'contact_name' => 'Ready Customer',
                    'contact_phone' => '09123456789',
                    'fulfillment' => 'delivery',
                    'delivery_address' => '123 Test St, Manila'
                ],
                12500
            );
            $ops->query("UPDATE ready_pair_orders SET created_at='2026-11-18 09:30:00' WHERE id=?", [$readyId]);
            $w = $ops->work('ready', $ops->order('ready', $readyId));
            $wf->act('ready', $readyId, 1, 'confirm_assign', ['work_version' => (string)$w['version'], 'assignee' => '3']);
            $ops->query("UPDATE admin_order_work SET confirmed_at='2026-11-20 14:45:00', assigned_at='2026-11-20 14:45:00' WHERE order_kind='ready' AND order_id=?", [$readyId]);

            // 2. Custom design request placed on Nov 12, 2026, first confirmed for Admin handling (assigned_at must stay NULL)
            $reqSvc = new CustomDesignRequests($conn);
            $reqId = $reqSvc->submit(2, bin2hex(random_bytes(16)), [
                'source' => 'own',
                'shoe' => [
                    'request_details' => [
                        'contact_name' => 'Custom Customer',
                        'contact_phone' => '09123456789',
                        'fulfillment' => 'delivery',
                        'delivery_address' => '456 Custom Ave, Cebu'
                    ]
                ],
                'notes' => 'Date visibility test',
                'images' => []
            ]);
            $ops->query("UPDATE custom_design_requests SET created_at='2026-11-12 16:20:00' WHERE id=?", [$reqId]);
            $order = $reqSvc->find($reqId, null);
            $reqSvc->change($reqId, 1, true, $order['version'], 'quote', [
                'customization_cost' => '500',
                'delivery_cost' => '150',
                'payment_instructions' => 'COD',
                'shoe_instructions' => 'Ship to VELTRA'
            ]);
            $order = $reqSvc->find($reqId, null);
            $reqSvc->change($reqId, 2, false, $order['version'], 'accept', ['payment_method' => 'cod']);
            $wReq = $ops->work('request', $ops->order('request', $reqId));
            $wf->act('request', $reqId, 1, 'confirm_assign', ['work_version' => (string)$wReq['version'], 'assignee' => 'admin']);
            $adminHandledWork = $ops->work('request', $ops->order('request', $reqId));

            echo json_encode([
                'readyId' => $readyId,
                'reqId' => $reqId,
                'secondStaffId' => $secondStaffId,
                'adminHandledAssignee' => $adminHandledWork['assignee'],
                'adminHandledAssignedAt' => $adminHandledWork['assigned_at'],
            ]);
        `));

        assert.equal(seeded.adminHandledAssignee, null, 'Admin-handled order has null assignee');
        assert.equal(seeded.adminHandledAssignedAt, null, 'Admin-handled order has null assigned_at');

        // Verify Admin order detail renders Placed date and omits Assigned date while Admin handles it
        const admin = f.client();
        await f.login(admin);
        const adminReqHtml = await (await admin(`/views/admin/customization-requests.php?view=requests&request=${seeded.reqId}`)).text();
        assert(adminReqHtml.includes('Assigned: <strong>Admin</strong>'), 'Admin handler label preserved');
        assert(adminReqHtml.includes('Placed <time datetime="2026-11-12T16:20:00">Nov 12, 2026</time>'), 'Admin detail shows Placed date');
        assert(!adminReqHtml.includes('<span>Assigned <time'), 'Admin-handled order should not show staff assignment timestamp');

        // Verify Staff A sees both Placed and Assigned dates on Dashboard, My Tasks, and Order Detail
        const staffA = f.client();
        await f.login(staffA, 'other');

        for (const route of ['/views/staff/workspace.php', '/views/staff/workspace.php?view=tasks']) {
            const html = await (await staffA(route)).text();
            assert(html.includes('Placed</th>'), `${route}: Placed column header present`);
            assert(html.includes('Assigned</th>'), `${route}: Assigned column header present`);
            assert(html.includes('data-col="placed"'), `${route}: Placed cell present`);
            assert(html.includes('data-col="assigned"'), `${route}: Assigned cell present`);
            assert(html.includes('<time datetime="2026-11-18"'), `${route}: Ready order placed datetime present`);
            assert(html.includes('Nov 18, 2026'), `${route}: Ready order placed date formatted like Admin`);
            assert(html.includes('<time datetime="2026-11-20T14:45:00"'), `${route}: Ready order assigned datetime present`);
            assert(html.includes('Nov 20, 2026'), `${route}: Ready order assigned date present`);
            assert(html.includes('2:45 pm'), `${route}: Ready order assigned time present`);
        }

        const detailHtmlA = await (await staffA(`/views/staff/workspace.php?kind=ready&order=${seeded.readyId}`)).text();
        assert(detailHtmlA.includes('<dt>Order placed</dt>'), 'Staff order detail shows Order placed label');
        assert(detailHtmlA.includes('Nov 18, 2026 · 9:30 am'), 'Staff order detail shows exact order placed date & time');
        assert(detailHtmlA.includes('<dt>Assigned to you</dt>'), 'Staff order detail shows Assigned to you label');
        assert(detailHtmlA.includes('Nov 20, 2026 · 2:45 pm'), 'Staff order detail shows exact assignment date & time');

        // Assign Admin-handled custom request to Staff A -> assigned_at should be populated now (different from earlier confirmed_at)
        const assignedCustom = JSON.parse(f.php(`
            $ops = new AdminOperations($conn);
            $wf = new DeliveryWorkflow($conn);
            $ops->query("UPDATE admin_order_work SET confirmed_at='2026-11-15 10:00:00' WHERE order_kind='request' AND order_id=?", [${seeded.reqId}]);
            $w = $ops->work('request', $ops->order('request', ${seeded.reqId}));
            $wf->act('request', ${seeded.reqId}, 1, 'reassign', [
                'work_version' => (string)$w['version'],
                'assignee' => '3',
                'reason' => 'Handing off to Staff A'
            ]);
            echo json_encode($ops->work('request', $ops->order('request', ${seeded.reqId})));
        `));
        assert.equal(Number(assignedCustom.assignee), 3);
        assert.equal(assignedCustom.confirmed_at, '2026-11-15 10:00:00', 'confirmed_at remains unchanged on assignment');
        assert(assignedCustom.assigned_at && assignedCustom.assigned_at > '2026-11-15 10:00:00', 'assigned_at records the new assignment timestamp');

        // Reassign ready-to-wear order from Staff A -> Staff B -> assigned_at updates while confirmed_at stays unchanged
        const reassignedReady = JSON.parse(f.php(`
            $ops = new AdminOperations($conn);
            $wf = new DeliveryWorkflow($conn);
            $w = $ops->work('ready', $ops->order('ready', ${seeded.readyId}));
            $wf->act('ready', ${seeded.readyId}, 1, 'reassign', [
                'work_version' => (string)$w['version'],
                'assignee' => '${seeded.secondStaffId}',
                'reason' => 'Shift handover to Staff B'
            ]);
            echo json_encode($ops->work('ready', $ops->order('ready', ${seeded.readyId})));
        `));
        assert.equal(Number(reassignedReady.assignee), seeded.secondStaffId);
        assert.equal(reassignedReady.confirmed_at, '2026-11-20 14:45:00', 'confirmed_at stays original confirmation time on reassignment');
        assert(reassignedReady.assigned_at && reassignedReady.assigned_at > '2026-11-20 14:45:00', 'assigned_at updates to the reassignment timestamp');

        // Staff A loses access to reassigned order; Staff B sees original Placed date and NEW Assigned date
        assert.equal((await staffA(`/views/staff/workspace.php?kind=ready&order=${seeded.readyId}`)).status, 404);
        const staffB = f.client();
        await f.login(staffB, 'second');
        const tasksHtmlB = await (await staffB('/views/staff/workspace.php?view=tasks')).text();
        assert(tasksHtmlB.includes('Nov 18, 2026'), 'Staff B sees original order placed date');
        assert(!tasksHtmlB.includes('Nov 20, 2026'), 'Staff B does NOT see old Staff A assignment date');
        const expectedNewDate = f.php(`echo date('M j, Y', strtotime('${reassignedReady.assigned_at}'));`);
        assert(tasksHtmlB.includes(expectedNewDate), 'Staff B sees new reassignment date');

        // Verify migration 040 backfill accurately restores assigned_at from admin_audit when re-applied
        f.php(`
            $conn->exec("UPDATE admin_audit SET created_at='2026-11-25 11:15:00' WHERE order_kind='ready' AND order_id=${seeded.readyId} AND action='reassign'");
            $conn->exec("ALTER TABLE admin_order_work DROP COLUMN assigned_at");
            $conn->exec("DELETE FROM database_migrations WHERE filename='040_staff_task_assigned_at.sql'");
        `);
        const migration = "$_SERVER['argv']=['tools/migrate.php','--apply'];$argv=$_SERVER['argv'];require 'tools/migrate.php';";
        assert(f.run(migration, { DB_NAME: f.database }).includes('Applied: 040_staff_task_assigned_at.sql'));
        const backfilled = JSON.parse(f.php(`
            echo json_encode($conn->query("SELECT assigned_at, confirmed_at FROM admin_order_work WHERE order_kind='ready' AND order_id=${seeded.readyId}")->fetch(PDO::FETCH_ASSOC));
        `));
        assert.equal(backfilled.assigned_at, '2026-11-25 11:15:00', 'Migration 040 backfills latest assignment timestamp from admin_audit');
        assert.equal(backfilled.confirmed_at, '2026-11-20 14:45:00', 'Migration 040 preserves confirmed_at');
    } finally {
        await f.close();
    }
});

test('Admin Orders shows latest order first and Staff My Tasks uses unified table with staff-only filters and latest-assigned-first order', { timeout: 120000 }, async () => {
    const f = await fixture();
    try {
        const seeded = JSON.parse(f.php(`
            $conn->exec("UPDATE users SET role='staff', active=1 WHERE user_id=3");
            $ops = new AdminOperations($conn);
            $wf = new DeliveryWorkflow($conn);
            $readySvc = new ReadyPairOrders($conn);
            $reqSvc = new CustomDesignRequests($conn);

            // Order 1 (older, needs admin action + more recently updated)
            $oldAdminReq = $reqSvc->submit(2, bin2hex(random_bytes(16)), [
                'source' => 'own',
                'shoe' => ['request_details' => ['contact_name' => 'Old Urgent Customer', 'contact_phone' => '09123456789', 'fulfillment' => 'delivery', 'delivery_address' => 'Old St']],
                'notes' => 'Older unreviewed request',
                'images' => []
            ]);
            $ops->query("UPDATE custom_design_requests SET created_at='2026-11-01 08:00:00', updated_at='2026-12-09 15:00:00' WHERE id=?", [$oldAdminReq]);

            // Order 2 (middle ready order assigned earlier with a due_date)
            $olderReady = $readySvc->createLines(2, [10036 => 1], [10036 => '820000'], [
                'checkout_key' => bin2hex(random_bytes(16)), 'payment_method' => 'cod', 'delivery_centavos' => '12500',
                'contact_name' => 'Earlier Assigned', 'contact_phone' => '09123456789', 'fulfillment' => 'delivery', 'delivery_address' => 'Earlier St'
            ], 12500);
            $ops->query("UPDATE ready_pair_orders SET created_at='2026-12-01 10:00:00', updated_at='2026-12-01 10:00:00' WHERE id=?", [$olderReady]);
            $w = $ops->work('ready', $ops->order('ready', $olderReady));
            $wf->act('ready', $olderReady, 1, 'confirm_assign', ['work_version' => (string)$w['version'], 'assignee' => '3']);
            $ops->query("UPDATE admin_order_work SET confirmed_at='2026-12-02 10:00:00', assigned_at='2026-12-02 10:00:00', due_date='2026-12-10' WHERE order_kind='ready' AND order_id=?", [$olderReady]);

            // Order 3 (latest ready order placed & assigned most recently, with NULL due_date)
            $newestReady = $readySvc->createLines(2, [10036 => 1], [10036 => '820000'], [
                'checkout_key' => bin2hex(random_bytes(16)), 'payment_method' => 'cod', 'delivery_centavos' => '12500',
                'contact_name' => 'Latest Customer', 'contact_phone' => '09123456789', 'fulfillment' => 'delivery', 'delivery_address' => 'Latest St'
            ], 12500);
            $ops->query("UPDATE ready_pair_orders SET created_at='2026-12-09 14:30:00', updated_at='2026-12-09 14:30:00' WHERE id=?", [$newestReady]);
            $w2 = $ops->work('ready', $ops->order('ready', $newestReady));
            $wf->act('ready', $newestReady, 1, 'confirm_assign', ['work_version' => (string)$w2['version'], 'assignee' => '3']);
            $ops->query("UPDATE admin_order_work SET confirmed_at='2026-12-09 14:35:00', assigned_at='2026-12-09 14:35:00', due_date=NULL WHERE order_kind='ready' AND order_id=?", [$newestReady]);

            echo json_encode([
                'oldAdminReq' => 'VR-' . str_pad((string)$oldAdminReq, 5, '0', STR_PAD_LEFT),
                'olderReady' => 'VP-' . str_pad((string)$olderReady, 5, '0', STR_PAD_LEFT),
                'newestReady' => 'VP-' . str_pad((string)$newestReady, 5, '0', STR_PAD_LEFT),
            ]);
        `));

        const orderNumbers = (html) => [...html.matchAll(/data-order-number="([^"]+)"/g)].map(m => m[1]);

        // Admin Orders All tab must show latest placed order #1 (not old urgent/recently-updated request)
        const admin = f.client();
        await f.login(admin);
        const adminOrdersHtml = await (await admin('/views/admin/customization-requests.php?view=orders')).text();
        assert.deepEqual(
            orderNumbers(adminOrdersHtml),
            [seeded.newestReady, seeded.olderReady, seeded.oldAdminReq],
            'Admin Orders lists strictly newest placed orders first'
        );

        // Staff My Tasks uses unified order-directory table with staff-only filters and latest-assigned-first ordering
        const staff = f.client();
        await f.login(staff, 'other');
        const staffTasksHtml = await (await staff('/views/staff/workspace.php?view=tasks')).text();
        assert(staffTasksHtml.includes('order-directory staff-order-directory'), 'Staff uses unified order directory card');
        assert(staffTasksHtml.includes('order-table staff-order-table'), 'Staff uses unified order table');
        assert(staffTasksHtml.includes('ui-stage-tabs'), 'Staff My Tasks shows stage tabs');
        assert(staffTasksHtml.includes('Needs your action'), 'Staff has Needs your action tab');
        assert(staffTasksHtml.includes('Awaiting Admin'), 'Staff has Awaiting Admin tab');
        assert(staffTasksHtml.includes('Completed'), 'Staff has Completed tab');
        assert(!staffTasksHtml.includes('Staff working'), 'Admin-only tab excluded from Staff My Tasks');
        assert(!staffTasksHtml.includes('Waiting for customer'), 'Admin-only tab excluded from Staff My Tasks');
        assert.deepEqual(
            orderNumbers(staffTasksHtml),
            [seeded.newestReady, seeded.olderReady],
            'Staff My Tasks lists newest assigned orders first (even when due_date is NULL)'
        );

        // Staff stage=active (Needs your action), type filter & search filter work cleanly
        const staffActiveHtml = await (await staff('/views/staff/workspace.php?view=tasks&stage=active')).text();
        assert.deepEqual(
            orderNumbers(staffActiveHtml),
            [seeded.newestReady, seeded.olderReady],
            'Needs your action tab returns active non-paused tasks (including rows where exception_status IS NULL)'
        );
        assert(staffActiveHtml.includes('data-attention="true"'), 'Needs your action tab highlights non-zero action count');
        const staffRefHtml = await (await staff('/views/staff/workspace.php?view=tasks&type=reference')).text();
        assert.deepEqual(orderNumbers(staffRefHtml), [], 'Type filter isolates reference orders');
        const staffSearchHtml = await (await staff('/views/staff/workspace.php?view=tasks&q=' + encodeURIComponent(seeded.newestReady))).text();
        assert.deepEqual(orderNumbers(staffSearchHtml), [seeded.newestReady], 'Search matches order number');
    } finally {
        await f.close();
    }
});
