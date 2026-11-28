const test = require('node:test');
const assert = require('node:assert/strict');
const path = require('node:path');
const fs = require('node:fs/promises');
const { randomBytes } = require('node:crypto');
const { execFileSync } = require('node:child_process');
const { pathToFileURL } = require('node:url');
const { startPhpServer, phpExecutable } = require('../tools/php-server.cjs');
const { chromium } = require(path.join(process.env.TEMP, 'soleform-dom-check/node_modules/playwright'));

test('simplified flow: persistent account, private designs, direct requests, quotes, payments, revisions and completion', { timeout: 300000 }, async () => {
  const database = 'veltra_flow_test_' + randomBytes(5).toString('hex');
  const password = 'Flow-test-password-47';
  const newPassword = 'Changed-flow-password-89';
  const { defaultDesign } = await import(pathToFileURL(path.resolve('src/js/studio/state.js')));
  const config = defaultDesign(102); config.size = 40;
  const image = await fs.readFile('assets/models/veltra-street-pair-preview.png');
  const preview = 'data:image/png;base64,' + image.toString('base64');
  const php = code => execFileSync(phpExecutable(), ['-r', `require 'autoload.php';require 'config/custom_requests.php';$conn->exec('USE '.getenv('FLOW_TEST_DB'));${code}`], {
    env: { ...process.env, FLOW_TEST_DB: database, FLOW_CONFIG: JSON.stringify(config), FLOW_PASSWORD: password, STRIPE_SECRET_KEY: 'sk_test_fixture', STRIPE_PUBLISHABLE_KEY: 'pk_test_fixture' }, encoding: 'utf8', windowsHide: true,
  }).trim();
  // The actual Stripe settlement service runs against a deterministic provider transport.
  const confirmCard = (kind, id) => php(`$remote=[];$s=new StripeCardPayments($conn,function($method,$path,$fields,$key)use(&$remote){if($method==='POST')$remote=['id'=>'pi_'.bin2hex(random_bytes(12)),'livemode'=>false,'currency'=>'php','amount'=>$fields['amount'],'amount_received'=>0,'metadata'=>$fields['metadata'],'status'=>'requires_payment_method','client_secret'=>'fixture_secret'];return $remote;});$owner=(int)$conn->query("SELECT user_id FROM users WHERE email='customer@example.test'")->fetchColumn();$p=$s->start('${kind}',${id},$owner);$remote['status']='succeeded';$remote['amount_received']=$remote['amount'];$s->refresh($p['attempt'],$owner);`);
  let server, browser, created = false;
  try {
    execFileSync(phpExecutable(), ['-r', `require 'autoload.php';$definition=$conn->query('SHOW CREATE TABLE users')->fetch(PDO::FETCH_NUM)[1];$conn->exec('CREATE DATABASE '.getenv('FLOW_TEST_DB').' CHARACTER SET utf8mb4');$conn->exec('USE '.getenv('FLOW_TEST_DB'));$conn->exec($definition);$conn->exec('ALTER TABLE users DROP COLUMN role');$conn->exec(file_get_contents('database/schema.sql'));foreach(['012_custom_design_requests','013_user_roles','014_manage_catalog','015_ready_pair_orders','016_ready_pair_payment_methods','017_cart_checkout','018_studio_saved_designs','025_admin_security','020_admin_operations'] as $m)$conn->exec(file_get_contents('database/migrations/'.$m.'.sql'));$q=$conn->prepare("INSERT INTO users(firstname,lastname,email,password,contact,birthdate,role) VALUES(?,'Test',?,?,'09123456789','2000-01-01',?)");foreach(['customer','admin','other'] as $role)$q->execute([ucfirst($role),$role.'@example.test',password_hash(getenv('FLOW_PASSWORD'),PASSWORD_DEFAULT),$role==='admin'?'admin':'customer']);`], { env: { ...process.env, FLOW_TEST_DB: database, FLOW_PASSWORD: password }, windowsHide: true });
    created = true;
    php(`foreach(['021_stripe_demo','022_stripe_card_fields','026_payment_environments'] as $m)$conn->exec(file_get_contents('database/migrations/'.$m.'.sql'));`);
    php(`$actor=(int)$conn->query("SELECT user_id FROM users WHERE role='admin' LIMIT 1")->fetchColumn();(new AdminSettings(new AdminOperations($conn)))->shop($actor,['delivery_fee'=>'125','payment_instructions'=>'TEST ONLY: project GCash payment instructions','contact'=>'Test shop contact','pickup'=>'Test pickup location','settings_version'=>'0']);`);
    server = await startPhpServer(process.cwd(), { env: { DB_NAME: database, STRIPE_SECRET_KEY: 'sk_test_fixture', STRIPE_PUBLISHABLE_KEY: 'pk_test_fixture' } });
    browser = await chromium.launch({ channel: 'msedge', headless: true, args: ['--enable-unsafe-swiftshader'] });
    const errors = [];
    async function makePage() {
      const context = await browser.newContext({ viewport: { width: 1366, height: 900 } });
      const page = await context.newPage();
      await page.route('**/*', r => r.request().url().startsWith(server.url) ? r.continue() : r.abort());
      page.on('pageerror', e => errors.push(e.message)); page.on('dialog', d => d.accept());
      return page;
    }
    async function login(page, who, pass = password, expected) {
      await page.goto(server.url + '/views/auth/login.php');
      await page.getByLabel('Email address').fill(who + '@example.test');
      await page.getByLabel('Password', { exact: true }).fill(pass);
      await page.getByRole('button', { name: 'Sign in', exact: true }).click();
      await page.waitForURL(expected || (who === 'admin' ? '**/views/admin/customization-requests.php?view=dashboard' : '**/views/customer/collection.php'));
    }
    const customer = await makePage(), admin = await makePage(), other = await makePage();
    await login(customer, 'customer'); await login(admin, 'admin'); await login(other, 'other');
    const stale = await makePage(); await login(stale, 'customer');
    await customer.goto(server.url + '/views/customer/profile.php');
    assert.equal(await customer.locator('[data-demo-action]').count(), 0);
    await customer.getByRole('button', { name: 'Edit', exact: true }).click();
    await customer.getByLabel('First name', { exact: true }).fill('Updated');
    await customer.getByLabel('Contact number', { exact: true }).fill('09987654321');
    await Promise.all([customer.waitForResponse(r => r.url().endsWith('/controllers/account_process.php')), customer.getByRole('button', { name: /Save/ }).click()]);
    await customer.waitForLoadState('networkidle'); await customer.reload();
    assert.equal(await customer.getByLabel('First name', { exact: true }).inputValue(), 'Updated');
    await customer.getByLabel('Current password', { exact: true }).fill(password);
    await customer.getByLabel('New password', { exact: true }).fill(newPassword);
    await customer.getByLabel('Confirm new password', { exact: true }).fill(newPassword);
    await Promise.all([customer.waitForResponse(r => r.url().endsWith('/controllers/account_process.php')), customer.getByRole('button', { name: 'Change Password', exact: true }).click()]);
    await customer.waitForLoadState('networkidle');
    await stale.goto(server.url + '/views/customer/orders.php'); assert(stale.url().includes('/views/auth/login.php'));
    const saved = await customer.evaluate(async ({ config, preview }) => {
      const repo = await import('/src/js/studio/repository.js');
      return repo.saveDesign({ config, preview });
    }, { config, preview });
    await customer.goto(server.url + '/views/customer/saved.php');
    await customer.locator('.studio-card').first().waitFor();
    assert(!(await customer.locator('main').innerText()).includes('Quiet Contrast'));
    assert.equal((await other.request.get(server.url + '/controllers/studio_designs.php?id=' + saved.id)).status(), 404);
    await customer.getByRole('button', { name: 'Delete design', exact: true }).click();
    await customer.reload(); assert.equal(await customer.locator('.studio-card').count(), 0);

    await customer.goto(server.url + '/views/customer/customize.php?template=veltra-street&mode=new');
    await customer.waitForFunction(() => document.querySelector('.workspace-actions .studio-primary')?.disabled === false);
    await customer.getByRole('button', { name: 'Review Design', exact: true }).click();
    await customer.getByRole('button', { name: 'Size 40', exact: true }).click();
    await customer.getByRole('button', { name: 'Submit for Review', exact: true }).click();
    await customer.waitForURL('**/views/customer/orders.php?request=*');
    const request = Number(new URL(customer.url()).searchParams.get('request'));
    assert(request > 0);
    await customer.getByRole('heading', { name: 'Under Review', exact: true }).waitFor();
    const quote = php(`$r=(new CustomDesignRequests($conn))->find(${request},null);$s=json_decode($r['shoe_snapshot'],true);echo $s['pricing']['lineCentavos'];`);
    const change = (action, input = {}) => php(`$s=new CustomDesignRequests($conn);$r=$s->find(${request},null);$actor=(int)$conn->query("SELECT user_id FROM users WHERE email='admin@example.test'")->fetchColumn();$s->change(${request},$actor,true,(int)$r['version'],${JSON.stringify(action)},json_decode(${JSON.stringify(JSON.stringify(input))},true));`);
    change('quote', { customization_cost: (Number(quote) / 100).toFixed(2), delivery_cost: '0', payment_instructions: 'Pay securely by card in My Orders.', shoe_instructions: '' });
    await customer.reload(); await customer.getByRole('button', { name: 'Accept Quote', exact: true }).click();
    await customer.getByRole('heading', { name: 'Awaiting Payment', exact: true }).waitFor();
    assert.equal(await customer.getByText('Submit Payment Proof', { exact: true }).count(), 0);
    assert.equal(await customer.getByRole('button', { name: 'Pay by card', exact: true }).count(), 1);
    const act = (action, input = {}) => php(`$ops=new AdminOperations($conn);$r=$ops->order('request',${request});$w=$ops->work('request',$r);$actor=(int)$conn->query("SELECT user_id FROM users WHERE email='admin@example.test'")->fetchColumn();$ops->act('request',${request},$actor,true,${JSON.stringify(action)},['work_version'=>(string)$w['version']]+json_decode(${JSON.stringify(JSON.stringify(input))},true));`);
    confirmCard('request', request);
    change('produce'); change('quality_check');
    act('qc_fail', { checks: ['size'], qc_notes: 'Finish needs rework.' });
    act('rework', { checks: [], qc_notes: 'Corrected finish.' }); change('quality_check');
    const checks = JSON.parse(php('echo json_encode(array_keys(AdminOperations::QC));'));
    act('qc_pass', { checks, qc_notes: 'All checks passed.' });
    change('ready_for_pickup', { message: 'Collect at the project shop.' }); change('complete');
    await customer.reload(); await customer.getByRole('heading', { name: 'Completed', exact: true }).waitFor();
    assert.equal((await other.request.get(server.url + '/controllers/custom_request_image.php?request=' + request + '&kind=reference')).status(), 404);

    await customer.goto(server.url + '/views/customer/orders.php');
    const token = await customer.locator('body').getAttribute('data-studio-csrf');
    const key = randomBytes(16).toString('hex');
    const multipart = { action: 'submit', submission_key: key, csrf_token: token, shoe_source: 'own', notes: 'Reference original', contact_name: 'Updated Test', contact_phone: '09987654321', fulfillment: 'pickup', reference: { name: 'reference.png', mimeType: 'image/png', buffer: image }, side: { name: 'side.png', mimeType: 'image/png', buffer: image }, top: { name: 'top.png', mimeType: 'image/png', buffer: image } };
    const submitted = await customer.request.post(server.url + '/controllers/custom_request.php', { multipart, headers: { Accept: 'application/json' } });
    assert.equal(submitted.status(), 200, await submitted.text());
    const referenceId = Number(php(`echo $conn->query("SELECT id FROM custom_design_requests WHERE submission_key='${key}'")->fetchColumn();`));
    php(`$s=new CustomDesignRequests($conn);$r=$s->find(${referenceId},null);$admin=(int)$conn->query("SELECT user_id FROM users WHERE role='admin' LIMIT 1")->fetchColumn();$s->change(${referenceId},$admin,true,$r['version'],'request_changes',['message'=>'Revise the reference.']);`);
    const version = php(`echo $conn->query('SELECT version FROM custom_design_requests WHERE id=${referenceId}')->fetchColumn();`);
    const revised = await customer.request.post(server.url + '/controllers/custom_request.php', { multipart: { ...multipart, action: 'revise', request: String(referenceId), version, notes: 'Reference revised' }, headers: { Accept: 'application/json' } });
    assert.equal(revised.status(), 200, await revised.text());
    assert.equal(Number(php(`echo $conn->query('SELECT COUNT(*) FROM admin_design_revisions WHERE request_id=${referenceId}')->fetchColumn();`)), 2);
    assert.equal((await customer.request.get(server.url + `/controllers/operation_image.php?id=${referenceId}&revision=0&kind=side`)).status(), 200);
    assert.equal((await other.request.get(server.url + `/controllers/operation_image.php?id=${referenceId}&revision=0&kind=side`)).status(), 404);

    const guest = await makePage();
    await guest.goto(server.url + '/index.php?page=templates');
    assert.equal(await guest.getByRole('link', { name: 'Sign in', exact: true }).count(), 1);
    const guestToken = await guest.locator('body').getAttribute('data-request-csrf');
    const guestKey = randomBytes(16).toString('hex');
    const prepared = await guest.request.post(server.url + '/controllers/studio_request.php', { data: { config, preview, csrf_token: guestToken, submission_key: guestKey, contact_name: 'Guest Test', contact_phone: '09123456789', fulfillment: 'pickup' } });
    assert.equal(prepared.status(), 200, await prepared.text());
    await login(guest, 'customer', newPassword, '**/views/customer/submit-design.php');
    await guest.getByRole('button', { name: 'Submit for Review', exact: true }).click();
    await guest.waitForURL('**/views/customer/orders.php?request=*');
    assert.equal(Number(php(`echo $conn->query("SELECT COUNT(*) FROM custom_design_requests WHERE submission_key='${guestKey}'")->fetchColumn();`)), 1);
    const duplicate = await guest.request.post(server.url + '/controllers/studio_request.php', { data: { config, preview, csrf_token: await guest.locator('body').getAttribute('data-studio-csrf'), submission_key: guestKey, contact_name: 'Guest Test', contact_phone: '09123456789', fulfillment: 'pickup' } });
    assert.equal(duplicate.status(), 200);
    assert.equal(Number(php(`echo $conn->query("SELECT COUNT(*) FROM custom_design_requests WHERE submission_key='${guestKey}'")->fetchColumn();`)), 1);

    await customer.goto(server.url + '/views/customer/checkout.php?variant=10036&quantity=1');
    assert.equal(await customer.locator('input[name="payment_method"][value="card"]').count(), 1);
    assert.equal(await customer.locator('input[name="payment_method"][value="gcash"]').count(), 0);
    const readyId=Number(php(`$s=new ReadyPairOrders($conn);$v=$s->selection(10036);$owner=(int)$conn->query("SELECT user_id FROM users WHERE email='customer@example.test'")->fetchColumn();echo $s->create($owner,10036,1,['checkout_key'=>bin2hex(random_bytes(16)),'unit_centavos'=>(string)$v['unit_centavos'],'delivery_centavos'=>'0','fulfillment'=>'pickup','payment_method'=>'card','contact_name'=>'Customer Test','contact_phone'=>'09123456789'],null);`));
    await customer.goto(server.url + '/views/customer/orders.php?ready=' + readyId);
    await customer.getByRole('heading', {name:'Awaiting Payment',exact:true}).waitFor();
    confirmCard('ready', readyId);
    php(`$ops=new AdminOperations($conn);$actor=(int)$conn->query("SELECT user_id FROM users WHERE role='admin' LIMIT 1")->fetchColumn();foreach(['confirmed','packing','pickup','completed'] as $next){$r=$ops->order('ready',${readyId});$w=$ops->work('ready',$r);$ops->act('ready',${readyId},$actor,true,'ready_stage',['work_version'=>(string)$w['version'],'stage'=>$next]);}`);
    await customer.reload();await customer.getByRole('heading',{name:'Completed',exact:true}).waitFor();
    await fs.mkdir('artifacts/flow-review', { recursive: true });
    for (const width of [1366, 768, 390, 320]) {
      for (const [page, url] of [[customer, '/views/customer/orders.php'], [customer, '/views/customer/profile.php'], [admin, '/views/admin/customization-requests.php?view=orders'], [admin, '/views/admin/customization-requests.php?view=production']]) {
        await page.setViewportSize({ width, height: 900 });
        const response = await page.goto(server.url + url, { waitUntil: 'networkidle' });
        assert.equal(response.status(), 200, url);
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), url + ' overflow at ' + width);
        assert(!/Fatal error|Warning:|Notice:/.test(await page.locator('body').innerText()), url);
      }
      if (width === 1366 || width === 390) {
        await customer.goto(server.url + '/views/customer/orders.php'); await customer.screenshot({ path: `artifacts/flow-review/orders-${width}.png`, fullPage: true });
        await admin.goto(server.url + '/views/admin/customization-requests.php?view=orders'); await admin.screenshot({ path: `artifacts/flow-review/admin-orders-${width}.png`, fullPage: true });
      }
    }
    assert.deepEqual(errors, []);
  } finally {
    await browser?.close(); await server?.close();
    if (created && /^veltra_flow_test_[a-f0-9]{10}$/.test(database)) php('if($conn->inTransaction())$conn->rollBack();$conn->exec("DROP DATABASE ".getenv("FLOW_TEST_DB"));');
  }
});
