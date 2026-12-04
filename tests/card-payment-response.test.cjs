const test = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');

function setup(respond) {
    const listeners = {}, requests = [], confirmations = [], redirects = [];
    const error = { hidden: true, textContent: '', append() {} };
    const button = { disabled: false, textContent: 'Pay' };
    const input = { inert: false };
    const form = {
        // Browsers expose the hidden action input here instead of the URL.
        action: { name: 'action', value: 'prepare' }, dataset: {},
        getAttribute: name => name === 'action' ? '/controllers/card_payment.php' : null,
        querySelector: selector => selector === '[data-card-error]' ? error : selector === '[type="submit"]' ? button : selector === '[data-open-card]' ? { addEventListener() {} } : null,
        querySelectorAll: () => [input], addEventListener: (name, fn) => { listeners[name] = fn; },
    };
    const context = {
        window: { location: { assign: url => redirects.push(url) } },
        location: { href: 'http://localhost/views/customer/orders.php?ready=1', origin: 'http://localhost' },
        document: { querySelectorAll: () => [form], createElement: () => ({ setAttribute() {} }), createTextNode: text => text },
        FormData: class { constructor(value) { assert.equal(value, form); this.action = 'prepare'; } },
        URL, setTimeout, clearTimeout,
        fetch: async (endpoint, options) => { requests.push({ endpoint, options }); return respond(); },
    };
    vm.runInNewContext(fs.readFileSync('src/js/card-payment.js', 'utf8'), context);
    const prototype = context.window.VeltraCardFields.prototype;
    let pending;
    const pay = prototype.pay;
    prototype.pay = function (...args) { pending = pay.apply(this, args); return pending; };
    prototype.mount = async function () {
        this.elements = { submit: async () => ({}) };
        this.stripe = { confirmPayment: async options => { confirmations.push(options); return {}; } };
    };
    return { error, button, input, requests, confirmations, redirects, submit: () => { listeners.submit({ preventDefault() {} }); return pending; } };
}
const json = (body, status = 200) => new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json; charset=utf-8' } });

test('order card submit uses the URL attribute despite the hidden action field', async () => {
    const ui = setup(() => json({ client_secret: 'pi_fixture_secret', return_url: '/controllers/card_payment.php?action=return' }));
    await ui.submit();
    assert.equal(ui.requests[0].endpoint, '/controllers/card_payment.php');
    assert.equal(ui.requests[0].options.body.action, 'prepare');
    assert.equal(ui.requests[0].options.credentials, 'same-origin');
    assert.equal(ui.confirmations.length, 1);
    assert.equal(ui.redirects.length, 1);
    assert.equal(ui.error.hidden, true);
});

for (const [name, respond, expected] of [
    ['HTML response', () => new Response('<!doctype html><h1>Not found</h1>', { status: 404 }), /Reload this page/],
    ['expired session', () => json({ error: 'Sign in again' }, 401), /Sign in again/],
    ['expired form', () => json({ error: 'This form expired. Reload before continuing.' }, 403), /form expired/],
    ['backend validation', () => json({ error: 'This order is already paid.' }, 422), /already paid/],
    ['gateway unavailable', () => json({ error: 'Card payment is temporarily unavailable.' }, 503), /temporarily unavailable/],
    ['malformed JSON', () => new Response('{broken', { headers: { 'Content-Type': 'application/json' } }), /Reload this page/],
    ['missing payment details', () => json({}), /Reload this page/],
    ['null JSON', () => json(null), /Invalid payment response/],
    ['redirected login page', () => ({ redirected: true, status: 200 }), /Reload this page/],
    ['connection failure', () => { throw new TypeError('Failed to fetch'); }, /Check your connection/],
]) test(name + ' is readable and safe to retry', async () => {
    const ui = setup(respond);
    await ui.submit();
    assert.match(ui.error.textContent, expected);
    assert.doesNotMatch(ui.error.textContent, /Unexpected token|doctype|SyntaxError/);
    assert.equal(ui.confirmations.length, 0);
    assert.equal(ui.redirects.length, 0);
    assert.equal(ui.button.disabled, false);
    assert.equal(ui.input.inert, false);
    await ui.submit();
    assert.equal(ui.requests.length, 2);
});

test('a double click cannot prepare or confirm a second payment', async () => {
    let resolve;
    const ui = setup(() => new Promise(done => { resolve = done; }));
    const first = ui.submit();
    await new Promise(done => setImmediate(done));
    await ui.submit();
    assert.equal(ui.requests.length, 1);
    resolve(json({ client_secret: 'pi_fixture_secret', return_url: '/return' }));
    await first;
    assert.equal(ui.confirmations.length, 1);
});
