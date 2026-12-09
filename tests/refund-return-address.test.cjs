const test = require('node:test');
const assert = require('node:assert/strict');
const { fixture } = require('./helpers/fixture.cjs');

test('return approval uses static shop shipping address from Settings with optional extra notes and safe fallback when unset', { timeout: 120000 }, async () => {
    const f = await fixture();
    try {
        const seeded = JSON.parse(f.php(`
            $conn->exec("UPDATE users SET role='staff', active=1 WHERE user_id=3");
            $ops = new AdminOperations($conn);
            $image = ['mime' => 'image/png', 'content' => file_get_contents('assets/models/white-court-pair-preview.png')];
            $service = new RefundRequests($conn);

            $makeReturn = function () use ($conn, $ops, $service, $image): array {
                $id = (new ReadyPairOrders($conn))->createLines(
                    2, [10036 => 1], [10036 => '820000'],
                    [
                        'checkout_key' => bin2hex(random_bytes(16)),
                        'payment_method' => 'cod',
                        'delivery_centavos' => '12500',
                        'contact_name' => 'Return Customer',
                        'contact_phone' => '09123456789',
                        'fulfillment' => 'delivery',
                        'delivery_address' => 'Customer address'
                    ],
                    12500
                );
                $ops->query("INSERT INTO admin_payments(order_kind,order_id,entry_kind,amount_centavos,method,status,payment_date,submitted_by,verified_by,verified_at,submission_key) VALUES('ready',?,'payment',832500,'cod','verified',CURRENT_DATE(),1,1,NOW(),?)", [$id, bin2hex(random_bytes(16))]);
                $ops->query("UPDATE ready_pair_orders SET status='paid' WHERE id=?", [$id]);
                $ops->work('ready', $ops->order('ready', $id), true);
                $ops->query("UPDATE admin_order_work SET fulfillment='completed',confirmed_at=NOW(),assigned_at=NOW(),delivered_at=NOW(),stock_state='consumed',assignee=3 WHERE order_kind='ready' AND order_id=?", [$id]);
                $refundId = $service->submit('ready', $id, 2, [
                    'submission_key' => bin2hex(random_bytes(16)),
                    'reason' => 'defective',
                    'description' => 'Sole separation on right shoe.'
                ], [$image]);
                return ['orderId' => $id, 'refundId' => $refundId];
            };

            $r1 = $makeReturn();
            $r2 = $makeReturn();
            $r3 = $makeReturn();
            echo json_encode(['r1' => $r1, 'r2' => $r2, 'r3' => $r3]);
        `));

        const admin = f.client();
        const staff = f.client();
        const customer = f.client();
        await f.login(admin);
        await f.login(staff, 'other');
        await f.login(customer, 'customer');

        // 1. Both Admin and Staff see the static Shop shipping address and optional notes textarea
        const adminHtml = await (await admin(`/views/admin/customization-requests.php?view=returns&refund=${seeded.r1.refundId}`)).text();
        assert(adminHtml.includes('Fixture VELTRA shop address'), 'Admin sees static shop shipping address');
        assert(adminHtml.includes('Additional return instructions'), 'Admin sees optional notes label');
        assert(adminHtml.includes('#shop-shipping-address'), 'Admin gets edit link to shop settings');

        const staffHtml = await (await staff(`/views/staff/workspace.php?view=returns&refund=${seeded.r1.refundId}`)).text();
        assert(staffHtml.includes('Fixture VELTRA shop address'), 'Staff sees static shop shipping address');
        assert(staffHtml.includes('Additional return instructions'), 'Staff sees optional notes label');
        assert(!staffHtml.includes('#shop-shipping-address'), 'Staff does not receive Admin settings link');
        assert(
            staffHtml.indexOf('class="refund-address-box"') < staffHtml.indexOf('data-refund-for="approve_return"'),
            'Static return address card is rendered outside the conditional return section so it is visible on initial page load'
        );

        const version = (id) => f.php(`echo $conn->query("SELECT version FROM refund_requests WHERE id=${id}")->fetchColumn();`);
        const savedInstructions = (id) => f.php(`echo $conn->query("SELECT return_instructions FROM refund_requests WHERE id=${id}")->fetchColumn();`);

        // 2. Staff approves r1 with BLANK additional notes -> saves the static shop shipping address automatically
        const res1 = await staff('/controllers/refund_request.php', {
            method: 'POST',
            body: new URLSearchParams({
                csrf_token: f.token(staffHtml),
                refund_id: String(seeded.r1.refundId),
                version: version(seeded.r1.refundId),
                action: 'approve_return',
                decision: 'Approved for inspection.',
                return_instructions: '',
            }),
        });
        assert.equal(res1.status, 303);
        assert.equal(savedInstructions(seeded.r1.refundId), 'Fixture VELTRA shop address', 'Blank notes saves static shop address verbatim');

        const custHtml1 = await (await customer(`/views/customer/orders.php?ready=${seeded.r1.orderId}`)).text();
        assert(custHtml1.includes('Return address &amp; instructions'), 'Customer sees Return address & instructions heading');
        assert(custHtml1.includes('Fixture VELTRA shop address'), 'Customer sees the static shop address');

        // 3. Admin approves r2 WITH optional additional notes -> saves "<shop address>\n\n<notes>"
        const adminHtml2 = await (await admin(`/views/admin/customization-requests.php?view=returns&refund=${seeded.r2.refundId}`)).text();
        const res2 = await admin('/controllers/refund_request.php', {
            method: 'POST',
            body: new URLSearchParams({
                csrf_token: f.token(adminHtml2),
                refund_id: String(seeded.r2.refundId),
                version: version(seeded.r2.refundId),
                action: 'approve_return',
                decision: 'Send back in original box.',
                assignee: '',
                return_instructions: 'Write your order number on the parcel.',
            }),
        });
        assert.equal(res2.status, 303);
        assert.equal(
            savedInstructions(seeded.r2.refundId),
            'Fixture VELTRA shop address\n\nWrite your order number on the parcel.',
            'Optional notes append cleanly below the static shop address'
        );

        // 4. Fallback when shop shipping address is cleared/unset in Settings
        f.php(`$conn->exec("UPDATE admin_settings SET value_json=JSON_SET(value_json,'$.shipping_address','') WHERE setting_key='shop'");`);

        const adminHtml3 = await (await admin(`/views/admin/customization-requests.php?view=returns&refund=${seeded.r3.refundId}`)).text();
        assert(adminHtml3.includes('Return address not configured'), 'Admin sees missing-address notice');
        assert(adminHtml3.includes('Open shop settings'), 'Admin sees link to configure shop settings');

        const staffHtml3 = await (await staff(`/views/staff/workspace.php?view=returns&refund=${seeded.r3.refundId}`)).text();
        assert(staffHtml3.includes('Return address not configured'), 'Staff sees missing-address notice');
        assert(!staffHtml3.includes('Open shop settings'), 'Staff does not see Admin settings link');

        // Server rejects blank return_instructions when no shop address is configured
        const beforeVersion = version(seeded.r3.refundId);
        await staff('/controllers/refund_request.php', {
            method: 'POST',
            body: new URLSearchParams({
                csrf_token: f.token(staffHtml3),
                refund_id: String(seeded.r3.refundId),
                version: beforeVersion,
                action: 'approve_return',
                decision: 'Return please.',
                return_instructions: '',
            }),
        });
        assert.equal(version(seeded.r3.refundId), beforeVersion, 'Blank return instructions rejected when no shop address is configured');

        // Manual return instructions still work as fallback
        const staffHtml3Retry = await (await staff(`/views/staff/workspace.php?view=returns&refund=${seeded.r3.refundId}`)).text();
        const res3 = await staff('/controllers/refund_request.php', {
            method: 'POST',
            body: new URLSearchParams({
                csrf_token: f.token(staffHtml3Retry),
                refund_id: String(seeded.r3.refundId),
                version: version(seeded.r3.refundId),
                action: 'approve_return',
                decision: 'Return please.',
                return_instructions: 'Manual Fallback Address, Cabuyao Laguna',
            }),
        });
        assert.equal(res3.status, 303);
        assert.equal(savedInstructions(seeded.r3.refundId), 'Manual Fallback Address, Cabuyao Laguna');
    } finally {
        await f.close();
    }
});
