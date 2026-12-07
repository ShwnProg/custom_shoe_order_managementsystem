<?php

require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/google.php';
require_once __DIR__ . '/../classes/GoogleTokenVerifier.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Unable to sign in with Google. Please try again.', [], 405);
}

if (strcasecmp((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''), 'XMLHttpRequest') !== 0) {
    json_response(false, 'Unable to sign in with Google. Please try again.', [], 403);
}

if (!csrf_is_valid(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    json_response(false, 'Your sign-in request expired. Please refresh the page and try again.', [], 403);
}

if (!google_oauth_is_configured()) {
    json_response(false, 'Google sign-in is not available right now.', [], 503);
}

$code = is_string($_POST['code'] ?? null) ? trim($_POST['code']) : '';
$redirectUri = is_string($_POST['redirect_uri'] ?? null) ? trim($_POST['redirect_uri']) : '';

if ($code === '' || strlen($code) > 4096) {
    json_response(false, 'Unable to sign in with Google. Please try again.', [], 400);
}

$redirectParts = parse_url($redirectUri);
$isLocalhost = in_array(strtolower((string) ($redirectParts['host'] ?? '')), ['localhost', '127.0.0.1', '::1'], true);
if (!is_array($redirectParts)
    || !isset($redirectParts['scheme'], $redirectParts['host'])
    || (!hash_equals('https', strtolower($redirectParts['scheme'])) && !($isLocalhost && hash_equals('http', strtolower($redirectParts['scheme']))))
    || isset($redirectParts['path']) && !in_array($redirectParts['path'], ['', '/'], true)
    || isset($redirectParts['query']) || isset($redirectParts['fragment'])
    || isset($redirectParts['user']) || isset($redirectParts['pass'])) {
    json_response(false, 'Unable to sign in with Google. Please try again.', [], 400);
}

// Google's popup ignores configured redirect URIs and binds the code to the
// calling page's origin. Check the browser's Origin header as well as CSRF;
// never substitute a stale deployment/local-development origin here.
$requestOrigin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
if ($requestOrigin === '' || !hash_equals($requestOrigin, $redirectUri)) {
    json_response(false, 'Your sign-in request could not be verified. Please refresh the page and try again.', [], 403);
}

$identityVerified = false;

try {
    require_once __DIR__.'/../autoload.php';
    if(!$conn instanceof PDO)throw new RuntimeException('Database unavailable.');
    AuthSecurity::rate($conn,'google-ip',(string)($_SERVER['REMOTE_ADDR']??''),30);
    $curl = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'code' => $code,
            'client_id' => google_client_id(),
            'client_secret' => google_client_secret(),
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ]),
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
    ]);
    $caBundle = google_ca_bundle();
    if ($caBundle !== null) {
        curl_setopt($curl, CURLOPT_CAINFO, $caBundle);
    }
    $body = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $curlError = curl_errno($curl);
    curl_close($curl);

    if ($body === false || $status === 0) {
        error_log('Google token exchange connection failed (cURL ' . $curlError . ').');
        json_response(false, 'Google sign-in is temporarily unavailable. Please try again shortly or sign in with your email.', [], 503);
    }

    $tokenResponse = is_string($body) ? json_decode($body, true) : null;
    if ($status !== 200 || !is_array($tokenResponse) || empty($tokenResponse['id_token'])) {
        $googleError = is_array($tokenResponse) && is_string($tokenResponse['error'] ?? null)
            ? preg_replace('/[^a-z0-9_.-]/i', '', $tokenResponse['error'])
            : 'invalid_response';
        error_log('Google token exchange rejected (' . $status . '): ' . $googleError);
        if (in_array($googleError, ['invalid_client', 'unauthorized_client', 'redirect_uri_mismatch'], true)) {
            json_response(false, 'Google sign-in needs a configuration update. Please sign in with your email for now.', [], 503);
        }
        json_response(false, 'Google could not complete this sign-in. Please select your account and try again.', [], 401);
    }

    // The popup code flow returns this token directly from Google's HTTPS token endpoint.
    // The per-session CSRF token above binds the browser callback to this session.
    $claims = (new GoogleTokenVerifier(google_client_id(), $caBundle))->verify((string) $tokenResponse['id_token']);
    if (!$claims) {
        error_log('Google ID token validation failed.');
        json_response(false, 'Unable to sign in with Google. Please try again.', [], 401);
    }
    $identityVerified = true;

    require_once __DIR__ . '/../autoload.php';
    require_once __DIR__ . '/../config/admin_requests.php';
    if (!$conn instanceof PDO) {
        throw new RuntimeException('Google sign-in database connection is unavailable.');
    }

    $email = strtolower((string) $claims['email']);
    $googleId = (string) $claims['sub'];
    if (strlen($email) > 200 || strlen($googleId) > 255) {
        json_response(false, 'Unable to sign in with Google. Please try again.', [], 400);
    }

    $limit = static function (string $value, int $length): string {
        return function_exists('mb_substr') ? mb_substr($value, 0, $length) : substr($value, 0, $length);
    };
    $displayName = trim((string) ($claims['name'] ?? ''));
    if ($displayName === '') {
        $displayName = strstr($email, '@', true) ?: 'VELTRA member';
    }
    $displayName = $limit($displayName, 150);
    $firstName = $limit(trim((string) ($claims['given_name'] ?? '')), 50);
    if ($firstName === '') {
        $firstName = $limit($displayName, 50);
    }

    $users = new User($conn);
    $result = $users->loginWithGoogle([
        'google_id' => $googleId,
        'email' => $email,
        'name' => $displayName,
        'firstname' => $firstName,
        'lastname' => $limit(trim((string) ($claims['family_name'] ?? '')), 50),
        'profile_image' => filter_var($claims['picture'] ?? '', FILTER_VALIDATE_URL)
            && strtolower((string) parse_url((string) $claims['picture'], PHP_URL_SCHEME)) === 'https'
                ? $limit((string) $claims['picture'], 2048)
                : null,
    ]);

    auth_session_start();
    $destination=AuthSecurity::login($conn,$result['user'],request_login_destination($conn,(int)$result['user']['user_id'],$_POST['request_draft']??null),'google');
    unset($_SESSION['csrf_token']);

    json_response(true, $result['created'] ? 'Your VELTRA account is ready.' : 'Welcome back to VELTRA.', [
        'redirect' => $destination,
    ]);
} catch (DomainException $exception) {
    if($exception->getCode()===429){header('Retry-After: 900');json_response(false,$exception->getMessage(),[],429);}
    json_response(false, 'Unable to sign in with Google. Please try again.', [], 409);
} catch (Throwable $exception) {
    error_log('Google sign-in failed: ' . get_class($exception));
    json_response(
        false,
        $identityVerified
            ? 'Something went wrong creating your account.'
            : 'Google sign-in is temporarily unavailable. Please try again shortly or sign in with your email.',
        [],
        $identityVerified ? 500 : 503
    );
}
