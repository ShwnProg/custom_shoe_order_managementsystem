const test = require('node:test');
const assert = require('node:assert/strict');
const { fixture } = require('./helpers/fixture.cjs');

test('payment preparation keeps authentication, CSRF and order validation errors as JSON', { timeout: 120000 }, async () => {
    const f = await fixture();
    try {
        const guest = f.client(), customer = f.client(), other = f.client();
        const post = (client, fields) => client('/controllers/card_payment.php', {
            method: 'POST', headers: { Accept: 'application/json' },
            body: new URLSearchParams({ action: 'prepare', order_kind: 'ready', order_id: '1', ...fields }),
        });
        async function error(response, status, message) {
            assert.equal(response.status, status);
            assert.match(response.headers.get('content-type'), /application\/json/);
            assert.equal(response.headers.get('location'), null);
            assert.match((await response.json()).error, message);
        }
        await error(await post(guest, {}), 401, /Sign in/);
        await f.login(customer, 'customer');
        await error(await post(customer, { csrf_token: 'expired' }), 403, /form expired/);
        const html = await (await customer('/views/customer/checkout.php')).text();
        const token = f.token(html);
        await error(await post(customer, { csrf_token: token }), 422, /not found/i);
        const id = f.php(`echo (new ReadyPairOrders($conn))->createLines(2,[10036=>1],[10036=>'820000'],['checkout_key'=>bin2hex(random_bytes(16)),'fulfillment'=>'delivery','payment_method'=>'card','contact_name'=>'Test customer','contact_phone'=>'09123456789','delivery_address'=>'Disposable test address','delivery_centavos'=>'12500'],12500);`);
        await f.login(other, 'other');
        const otherHtml = await (await other('/views/customer/checkout.php')).text();
        await error(await post(other, { csrf_token: f.token(otherHtml), order_id: id }), 422, /not found/i);
        // COD is rejected before any provider request; no payment can be made by these tests.
        f.php(`$conn->exec("UPDATE ready_pair_orders SET payment_method='cod',status='cod_pending' WHERE id=${Number(id)}");`);
        await error(await post(customer, { csrf_token: token, order_id: id }), 422, /Cash on Delivery/);
        assert.equal(f.php('echo $conn->query("SELECT COUNT(*) FROM stripe_card_payments")->fetchColumn();'), '0');
        assert.equal(f.php('echo $conn->query("SELECT COUNT(*) FROM admin_payments")->fetchColumn();'), '0');
    } finally { await f.close(); }
});
