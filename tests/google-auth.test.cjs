const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const crypto = require('node:crypto');
const { spawnSync } = require('node:child_process');
const { startPhpServer, phpExecutable } = require('../tools/php-server.cjs');
const { chromium } = require(path.join(process.env.TEMP, 'soleform-dom-check/node_modules/playwright'));

test('Google ID tokens require a valid signature, audience, issuer, expiry and verified email', () => {
  const directory = fs.mkdtempSync(path.join(os.tmpdir(), 'veltra-google-test-'));
  try {
    const { privateKey, publicKey } = crypto.generateKeyPairSync('rsa', { modulusLength: 2048 });
    fs.writeFileSync(path.join(directory, 'soleform-google-certs.json'), JSON.stringify({ test: publicKey.export({ type: 'spki', format: 'pem' }) }));
    const now = Math.floor(Date.now() / 1000);
    const claims = { iss: 'https://accounts.google.com', aud: 'test-client', sub: '123', email: 'member@example.com', email_verified: true, iat: now, exp: now + 3600, nonce: 'test-nonce' };
    const sign = (changes = {}, key = privateKey) => {
      const payload = [Buffer.from(JSON.stringify({ alg: 'RS256', kid: 'test' })).toString('base64url'), Buffer.from(JSON.stringify({ ...claims, ...changes })).toString('base64url')].join('.');
      return payload + '.' + crypto.sign('RSA-SHA256', Buffer.from(payload), key).toString('base64url');
    };
    const otherKey = crypto.generateKeyPairSync('rsa', { modulusLength: 2048 }).privateKey;
    const tokens = [sign(), sign({ aud: 'wrong-client' }), sign({ iss: 'https://attacker.example' }), sign({ exp: now - 300 }), sign({ email_verified: false }), sign({ nonce: 'wrong-nonce' }), sign({}, otherKey), 'malformed'];
    const script = `require getcwd() . '/classes/GoogleTokenVerifier.php'; $tokens = json_decode(stream_get_contents(STDIN), true); $verifier = new GoogleTokenVerifier('test-client'); echo json_encode(array_map(fn($token) => $verifier->verify($token, 'test-nonce') !== null, $tokens));`;
    const result = spawnSync(phpExecutable(), ['-d', `sys_temp_dir="${directory.replace(/\\/g, '/')}"`, '-r', script], { input: JSON.stringify(tokens), encoding: 'utf8' });
    assert.equal(result.status, 0, result.stderr);
    assert.deepEqual(JSON.parse(result.stdout), [true, false, false, false, false, false, false, false]);
  } finally {
    // Only remove the unique test directory created above.
    assert.equal(path.dirname(path.resolve(directory)), path.resolve(os.tmpdir()));
    assert.ok(path.basename(directory).startsWith('veltra-google-test-'));
    fs.rmSync(directory, { recursive: true, force: true });
  }
});

test('Google endpoint rejects untrusted and malformed requests with JSON', { timeout: 30000 }, async () => {
  const server = await startPhpServer();
  try {
    const login = await fetch(server.url + '/views/auth/login.php');
    const html = await login.text();
    const cookie = login.headers.get('set-cookie').split(';')[0];
    const token = html.match(/data-csrf-token="([^"]+)"/)[1];
    const endpoint = server.url + '/controllers/google_login_process.php';
    const cases = [
      { method: 'GET', status: 405 },
      { body: { csrf_token: token }, ajax: false, status: 403 },
      { body: { csrf_token: 'wrong' }, status: 403 },
      { body: { 'csrf_token[]': token }, status: 403 },
      { body: { csrf_token: token, code: '' }, status: 400 },
      { body: { csrf_token: token, code: 'test', redirect_uri: 'https://user:pass@example.com' }, status: 400 },
      { body: { csrf_token: token, code: 'test', redirect_uri: server.url }, origin: 'https://attacker.example', status: 403 },
      { body: { csrf_token: token, code: 'test', redirect_uri: server.url }, status: 403 },
    ];
    for (const item of cases) {
      const headers = { Cookie: cookie };
      if (item.ajax !== false) headers['X-Requested-With'] = 'XMLHttpRequest';
      if (item.origin) headers.Origin = item.origin;
      const response = await fetch(endpoint, { method: item.method || 'POST', headers, body: item.body && new URLSearchParams(item.body) });
      assert.equal(response.status, item.status);
      assert.match(response.headers.get('content-type'), /application\/json/);
      assert.equal((await response.json()).success, false);
    }
  } finally { await server.close(); }
});

test('Google accounts are created, reused and linked without overwriting local passwords', () => {
  const script = `
    require getcwd() . '/autoload.php';
    if (!$conn instanceof PDO) throw new RuntimeException('Test database is unavailable.');
    // Connection-local temporary table shadows users without changing customer records.
    $schema = $conn->query('SHOW CREATE TABLE users')->fetch(PDO::FETCH_NUM)[1];
    $conn->exec(preg_replace('/^CREATE TABLE /', 'CREATE TEMPORARY TABLE ', $schema, 1));
    $users = new User($conn);
    $profile = ['google_id' => 'google-test-1', 'email' => 'google-test@example.com', 'name' => 'Test Member', 'firstname' => 'Test', 'lastname' => 'Member', 'profile_image' => null];
    $created = $users->loginWithGoogle($profile);
    $again = $users->loginWithGoogle($profile);
    $password = password_hash('test-local-password', PASSWORD_DEFAULT);
    $insert = $conn->prepare('INSERT INTO users (firstname, lastname, email, password) VALUES (?, ?, ?, ?)');
    $insert->execute(['Local', 'Member', 'local-test@example.com', $password]);
    $localId = $conn->lastInsertId();
    $profile['email'] = 'local-test@example.com'; $profile['google_id'] = 'google-test-2';
    $linked = $users->loginWithGoogle($profile);
    $profile['google_id'] = 'conflicting-subject';
    $conflictRejected = false;
    try { $users->loginWithGoogle($profile); } catch (DomainException $error) { $conflictRejected = true; }
    echo json_encode([
      'created' => $created['created'],
      'google_provider' => $created['user']['provider'] === 'google',
      'passwordless' => $created['user']['password'] === null,
      'reused' => !$again['created'] && $again['user']['user_id'] === $created['user']['user_id'],
      'linked' => !$linked['created'] && (string)$linked['user']['user_id'] === (string)$localId,
      'password_preserved' => $linked['user']['password'] === $password,
      'conflict_rejected' => $conflictRejected,
      'transaction_closed' => !$conn->inTransaction(),
      'only_two_accounts' => (int)$conn->query('SELECT COUNT(*) FROM users')->fetchColumn() === 2
    ]);
  `;
  const result = spawnSync(phpExecutable(), ['-r', script], { encoding: 'utf8' });
  assert.equal(result.status, 0, result.stderr);
  const checks = JSON.parse(result.stdout);
  for (const [name, passed] of Object.entries(checks)) assert.equal(passed, true, name);
});

test('Google popup uses the real origin, preserves drafts, and recovers after errors', { timeout: 60000 }, async () => {
  const server = await startPhpServer();
  let browser;
  try {
    browser = await chromium.launch({ channel: 'msedge', headless: true });
    const page = await browser.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.route('https://cdn.jsdelivr.net/npm/sweetalert2@11', route => route.fulfill({ contentType: 'application/javascript', body: 'window.Swal = { fire: value => { window.lastMessage = value; } };' }));
    await page.route('https://accounts.google.com/gsi/client', route => route.fulfill({ contentType: 'application/javascript', body: 'window.google = { accounts: { oauth2: { initCodeClient: options => { window.googleOptions = options; return { requestCode: () => { window.requestCount = (window.requestCount || 0) + 1; } }; } } } };' }));
    await page.goto(server.url + '/views/auth/login.php');
    await page.waitForFunction(() => !!window.googleOptions);
    const button = page.locator('[data-google-sign-in]');
    await button.click();
    assert.equal(await button.isDisabled(), true);
    await page.evaluate(() => window.googleOptions.error_callback({ type: 'popup_closed' }));
    assert.equal(await button.isDisabled(), false);
    assert.equal(await page.evaluate(() => window.lastMessage.title), 'Sign-in Cancelled');
    await button.click();
    await page.evaluate(() => window.googleOptions.error_callback({ type: 'popup_failed_to_open' }));
    assert.equal(await button.isDisabled(), false);
    await page.evaluate(() => {
      const draft = document.createElement('input'); draft.name = 'request_draft'; draft.value = 'draft-test'; document.getElementById('LoginForm').append(draft);
    });
    let posted;
    await page.route('**/controllers/google_login_process.php', async route => {
      posted = route.request().postData();
      await route.fulfill({ contentType: 'application/json', status: 503, body: JSON.stringify({ success: false, message: 'Google sign-in is temporarily unavailable.' }) });
    });
    await button.click();
    await page.evaluate(() => window.googleOptions.callback({ code: 'test-code' }));
    assert.match(posted, new RegExp(server.url.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')));
    assert.match(posted, /draft-test/);
    assert.equal(await button.isDisabled(), false);
    assert.equal(await page.locator('body').evaluate(body => body.classList.contains('auth-is-loading')), false);
    await page.unroute('**/controllers/google_login_process.php');
    await page.route('**/controllers/google_login_process.php', route => route.fulfill({ contentType: 'application/json', body: JSON.stringify({ success: true, message: 'Welcome back.', redirect: '/index.php' }) }));
    await button.click();
    await page.evaluate(() => window.googleOptions.callback({ code: 'new-code' }));
    assert.equal(await page.evaluate(() => window.lastMessage.title), 'Login Successful');
    assert.deepEqual(errors, []);
  } finally { if (browser) await browser.close(); await server.close(); }
});
