const test = require('node:test');
const assert = require('node:assert/strict');
const { fixture } = require('./helpers/fixture.cjs');

test('Profile addresses unlock checkout and own-shoe quotes retain the shop shipping destination', { timeout: 120000 }, async () => {
    const f = await fixture();
    try {
        f.php(`$conn->exec("DELETE FROM customer_delivery_addresses WHERE user_id=2");
            $conn->exec("UPDATE users SET role='staff' WHERE user_id=3");
            $conn->exec("UPDATE admin_settings SET value_json=JSON_REMOVE(value_json,'$.shipping_address') WHERE setting_key='shop'");`);
        const customer = f.client(), admin = f.client(), staff = f.client();
        for (const [client, role] of [[customer, 'customer'], [admin, 'admin'], [staff, 'other']]) await f.login(client, role);
        const checkoutUrl = '/views/customer/checkout.php?variant=10036&quantity=1';
        const profileUrl = '/views/customer/profile.php?address_for=pair%3A10036%3A1';
        const accountUrl = '/controllers/account_process.php';
        const localityFields = { area: 'Southern Leyte', city_code: '086407000', barangay_code: '086407001', address_line: '12 Test Street' };
        const address = '12 Test Street, Abgao (Pob.), City of Maasin, Southern Leyte, Philippines';
        const updatedAddress = '14 New Street, Abgao (Pob.), City of Maasin, Southern Leyte, Philippines. Landmark: Near the market';
        const updatedFields = { ...localityFields, address_line: '14 New Street', landmark: 'Near the market' };
        const api = '/controllers/philippine_localities.php';
        const cities = await (await customer(api + '?area=Southern%20Leyte')).json();
        assert(cities.some(row => row.code === localityFields.city_code && row.name === 'Maasin City'));
        assert(!cities.some(row => row.code === '012801000'));
        const barangays = await (await customer(api + '?city=' + localityFields.city_code)).json();
        assert(barangays.some(row => row.code === localityFields.barangay_code && row.name === 'Abgao (Pob.)'));
        assert.equal((await customer(api + '?city=invalid')).status, 404);
        assert.equal((await customer(api + '?area=invalid')).status, 404);
        const post = (client, url, data, json = false) => client(url, {
            method: 'POST', body: new URLSearchParams(data), headers: json ? { Accept: 'application/json' } : {},
        });
        let checkout = await (await customer(checkoutUrl)).text();
        assert.match(checkout, /Add a delivery address to continue/);
        assert(!checkout.includes('data-ready-checkout'));
        const profile = await (await customer(profileUrl)).text();
        const csrf = f.token(profile);
        assert.match(profile, /id="profile-delivery-country" value="Philippines" readonly/);
        const blocked = await post(customer, checkoutUrl, {
            csrf_token: csrf, card_action: 'prepare', payment_method: 'card', delivery_address: 'An unsaved address',
        });
        assert.equal(blocked.status, 422);
        assert.match((await blocked.json()).error, /save a delivery address/i);
        await post(customer, accountUrl, {
            csrf_token: csrf, action: 'delivery_address', ...localityFields, area: 'Leyte',
        });
        assert.match(await (await customer(profileUrl)).text(), /Select a city or municipality in your chosen province or area/);
        await post(customer, accountUrl, {
            csrf_token: csrf, action: 'delivery_address', ...localityFields, barangay_code: '012801001',
        });
        assert.match(await (await customer(profileUrl)).text(), /Select a barangay in your chosen city or municipality/);
        const saved = await post(customer, accountUrl, {
            csrf_token: csrf, action: 'delivery_address', ...localityFields, address_for: 'pair:10036:1', user_id: '3',
        });
        assert.equal(saved.headers.get('location'), checkoutUrl);
        checkout = await (await customer(checkoutUrl)).text();
        assert(checkout.includes('>' + address + '</textarea>'));
        assert.match(checkout, /id="ready-address"[^>]+readonly/);
        const changed = await post(customer, checkoutUrl, {
            csrf_token: csrf, card_action: 'prepare', payment_method: 'card', delivery_address: 'Untrusted address',
        });
        assert.equal(changed.status, 422);
        assert.match((await changed.json()).error, /address changed/i);
        const placed = await post(customer, checkoutUrl, {
            csrf_token: csrf, checkout_key: checkout.match(/name="checkout_key" value="([^"]+)"/)[1],
            unit_centavos: '820000', delivery_centavos: '12500', fulfillment: 'delivery', payment_method: 'cod',
            contact_name: 'Test Customer', contact_phone: '09123456789', delivery_address: address,
        });
        const placedId = Number(new URL(placed.headers.get('location'), f.server.url).searchParams.get('ready'));
        assert(placedId > 0);
        await post(customer, accountUrl, { csrf_token: csrf, action: 'delivery_address', ...updatedFields });
        assert.equal(f.php(`echo $conn->query('SELECT delivery_address FROM ready_pair_orders WHERE id=${placedId}')->fetchColumn();`), address);
        const { defaultDesign } = await import('../src/js/studio/state.js');
        const config = { ...defaultDesign(101), size: 40 };
        const studio = await customer('/controllers/studio_request.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                csrf_token: csrf, submission_key: 'b'.repeat(32), config,
                preview: 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a1+0AAAAASUVORK5CYII=',
                contact_name: 'Test Customer', contact_phone: '09123456789', fulfillment: 'delivery',
            }),
        });
        assert.equal(studio.status, 200);
        assert((await (await customer('/views/customer/checkout.php?cart=1')).text()).includes('>' + updatedAddress + '</textarea>'));
        const updatedProfile = await (await customer(profileUrl)).text();
        assert.match(updatedProfile, /data-selected="086407000"/);
        assert.match(updatedProfile, /value="Southern Leyte" selected/);
        assert.match(updatedProfile, /data-selected="086407001"/);
        assert.match(updatedProfile, /value="Near the market"/);
        const staffProfile = await (await staff('/views/staff/workspace.php?view=profile')).text();
        assert(!staffProfile.includes('name="delivery_address"'));
        const requestId = Number(f.php(`
            $details=['contact_name'=>'Test Customer','contact_phone'=>'09123456789','fulfillment'=>'delivery','delivery_address'=>'Quote-specific address'];
            echo (new CustomDesignRequests($conn))->submit(2,bin2hex(random_bytes(16)),['source'=>'own','shoe'=>['request_details'=>$details],'notes'=>'Own shoes','images'=>[]]);`));
        const requestUrl = '/views/admin/customization-requests.php?request=' + requestId;
        const customerOrder = '/views/customer/orders.php?request=' + requestId;
        let requestPage = await (await admin(requestUrl)).text();
        assert.match(requestPage, /Open shop settings/);
        const quoteFields = { csrf_token: f.token(requestPage), area: 'admin', request: String(requestId), version: '1',
            action: 'quote', customization_cost: '1250.00', delivery_cost: '125.00', shoe_instructions: 'Include the order number.' };
        const missingShop = await post(admin, '/controllers/custom_request.php', quoteFields, true);
        assert.equal(missingShop.status, 422);
        assert.match((await missingShop.json()).message, /shop shipping address/i);
        const settingsUrl = '/views/admin/customization-requests.php?view=settings';
        const settings = await (await admin(settingsUrl)).text();
        const saveShop = async shippingAddress => {
            const version = f.php("echo (new AdminSettings(new AdminOperations($conn)))->version('shop');");
            const response = await post(admin, '/controllers/admin_operations.php', {
                csrf_token: f.token(settings), view: 'settings', action: 'shop_settings', settings_version: version,
                delivery_fee: '125.00', contact: 'Shop contact', shipping_address: shippingAddress,
            });
            assert.equal(response.status, 303);
        };
        await saveShop('Original VELTRA receiving address');
        requestPage = await (await admin(requestUrl)).text();
        assert.match(requestPage, /Original VELTRA receiving address/);
        const quote = await post(admin, '/controllers/custom_request.php', quoteFields, true);
        assert.equal(quote.status, 200);
        await saveShop('Updated VELTRA receiving address');
        assert.match(await (await staff('/views/staff/workspace.php?view=profile')).text(), /Updated VELTRA receiving address/);
        const sent = await (await customer(customerOrder)).text();
        assert.match(sent, /Original VELTRA receiving address/);
        assert.match(sent, /Include the order number/);
        assert(!sent.includes('Updated VELTRA receiving address'));
        f.php("$conn->exec('DELETE FROM customer_delivery_addresses WHERE user_id=2');");
        const accept = () => post(customer, '/controllers/custom_request.php', {
            csrf_token: csrf, request: String(requestId), version: '2', action: 'accept', payment_method: 'cod',
        }, true);
        assert.equal((await accept()).status, 422);
        assert.match(await (await customer(customerOrder)).text(), /Add delivery address to accept quote/);
        const quoteProfile = await (await customer('/views/customer/profile.php?address_for=quote%3A'+requestId)).text();
        assert.match(quoteProfile, /Previous address<\/strong><br>Quote-specific address/);
        const returnFromProfile = await post(customer, accountUrl, {
            csrf_token: csrf, action: 'delivery_address', ...updatedFields, address_for: 'quote:'+requestId,
        });
        assert.equal(returnFromProfile.headers.get('location'), customerOrder+'#order-quote');
        const accepted = await accept();
        assert.equal(accepted.status, 200);
        assert.match(await (await customer(customerOrder)).text(), /Quote-specific address/);
    } finally {
        await f.close();
    }
});
