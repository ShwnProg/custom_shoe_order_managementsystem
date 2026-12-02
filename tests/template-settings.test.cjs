const test = require('node:test');
const assert = require('node:assert/strict');
const {parseHTML} = require('linkedom');
const {fixture} = require('./helpers/fixture.cjs');

function settingsForm(document) {
  const form = document.querySelector('.admin-template-editor form[method="post"]');
  const values = new URLSearchParams();
  for (const input of form.querySelectorAll('input[name], select[name]')) {
    if (input.type === 'checkbox' && !input.hasAttribute('checked')) continue;
    const value = input.tagName === 'SELECT'
      ? (input.querySelector('option[selected]') || input.querySelector('option')).value
      : input.value;
    values.append(input.name, value);
  }
  values.set('action', 'catalog_settings');
  return {action: new URL(form.getAttribute('action'), 'http://localhost').pathname, values};
}

test('admin template cards open the correct settings and save independently', {timeout: 180000}, async () => {
  const f = await fixture();
  try {
    const admin = f.client();
    await f.login(admin);
    const catalog = JSON.parse(f.php('echo json_encode(StudioCatalog::catalog());'));
    for (const template of catalog.templates) {
      const route = '/views/admin/customization-requests.php?view=templates&template_id=' + template.id;
      const response = await admin(route);
      assert.equal(response.status, 200);
      const {document} = parseHTML(await response.text());
      assert.equal(document.querySelector('.admin-template-editor h2').textContent, template.name);
      assert.equal(document.querySelector('#template-picker'), null);
      const cards = [...document.querySelectorAll('.admin-template-card')];
      assert.equal(cards.filter(card => card.hasAttribute('aria-current')).length, 1);
      for (const card of cards) {
        const destination = new URL(card.getAttribute('href'), f.server.url);
        assert.equal(destination.pathname, '/views/admin/customization-requests.php');
        assert.equal(destination.searchParams.get('view'), 'templates');
        assert.equal(destination.hash, '#template-editor');
        const opened = await admin(destination.pathname + destination.search);
        assert.equal(opened.status, 200);
        const page = parseHTML(await opened.text()).document;
        assert.equal(page.querySelector('input[name="template_id"]').value, destination.searchParams.get('template_id'));
      }
      const {action, values} = settingsForm(document);
      values.set('base_price', template.id === 101 ? '2450.00' : '2550.00');
      const saved = await admin(action, {method: 'POST', body: values});
      assert.equal(saved.status, 303);
      assert.equal(new URL(saved.headers.get('location'), f.server.url).searchParams.get('template_id'), String(template.id));
      const current = JSON.parse(f.php('echo json_encode(StudioCatalog::catalog());'));
      assert.equal(current.templates.find(t => t.id === template.id).basePriceCentavos, template.id === 101 ? 245000 : 255000);
      // Replaying an old settings version must not overwrite the saved catalog.
      values.set('base_price', '1.00');
      await admin(action, {method: 'POST', body: values});
      const unchanged = JSON.parse(f.php('echo json_encode(StudioCatalog::catalog());'));
      assert.equal(unchanged.templates.find(t => t.id === template.id).basePriceCentavos, template.id === 101 ? 245000 : 255000);
    }
    const customer = f.client();
    await f.login(customer, 'customer');
    assert.equal((await customer('/views/admin/customization-requests.php?view=templates')).status, 403);
    assert.equal((await admin('/controllers/admin_operations.php', {method: 'POST', body: new URLSearchParams({action: 'catalog_settings', view: 'templates', template_id: '101'})})).status, 403);
  } finally {
    await f.close();
  }
});
