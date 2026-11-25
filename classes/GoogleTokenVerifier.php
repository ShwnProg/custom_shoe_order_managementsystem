<?php

final class GoogleTokenVerifier
{
    private const CERTIFICATES_URL = 'https://www.googleapis.com/oauth2/v1/certs';

    public function __construct(
        private readonly string $clientId,
        private readonly ?string $caBundle = null
    )
    {
    }

    public function verify(string $idToken, ?string $expectedNonce = null): ?array
    {
        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            return null;
        }

        $header = $this->decodeJsonPart($parts[0]);
        $claims = $this->decodeJsonPart($parts[1]);
        $signature = $this->base64UrlDecode($parts[2]);
        if (!$header || !$claims || $signature === false || ($header['alg'] ?? '') !== 'RS256') {
            return null;
        }

        $keyId = $header['kid'] ?? null;
        if (!is_string($keyId) || $keyId === '') {
            return null;
        }

        $certificates = $this->getCertificates();
        // Google rotates signing keys. A fresh token may use a key introduced
        // after this server cached the certificate set.
        if (!isset($certificates[$keyId])) {
            $certificates = $this->getCertificates(true);
        }
        if (!isset($certificates[$keyId])
            || openssl_verify($parts[0] . '.' . $parts[1], $signature, $certificates[$keyId], OPENSSL_ALGO_SHA256) !== 1) {
            return null;
        }

        $now = time();
        $audience = $claims['aud'] ?? null;
        $audienceIsValid = is_string($audience)
            ? hash_equals($this->clientId, $audience)
            : is_array($audience) && in_array($this->clientId, $audience, true);

        if (!in_array($claims['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)
            || !$audienceIsValid
            || !isset($claims['exp'], $claims['iat'])
            || (int) $claims['exp'] <= $now - 30
            || (int) $claims['iat'] > $now + 120
            || empty($claims['sub'])
            || empty($claims['email'])
            || !filter_var($claims['email'], FILTER_VALIDATE_EMAIL)
            || !$this->isTrue($claims['email_verified'] ?? false)) {
            return null;
        }

        if ($expectedNonce !== null
            && (!isset($claims['nonce']) || !is_string($claims['nonce']) || !hash_equals($expectedNonce, $claims['nonce']))) {
            return null;
        }

        if (is_array($audience) && isset($claims['azp']) && !hash_equals($this->clientId, (string) $claims['azp'])) {
            return null;
        }

        return $claims;
    }

    private function getCertificates(bool $refresh = false): array
    {
        $cacheFile = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'soleform-google-certs.json';
        if (!$refresh && is_readable($cacheFile) && filemtime($cacheFile) !== false && filemtime($cacheFile) > time() - 3600) {
            $cached = json_decode((string) file_get_contents($cacheFile), true);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $curl = curl_init(self::CERTIFICATES_URL);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        ]);
        if ($this->caBundle !== null) {
            curl_setopt($curl, CURLOPT_CAINFO, $this->caBundle);
        }
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $curlError = curl_errno($curl);
        curl_close($curl);

        $certificates = is_string($body) && $status === 200 ? json_decode($body, true) : null;
        if (!is_array($certificates) || $certificates === []) {
            throw new RuntimeException('Google signing certificates are unavailable (HTTP ' . $status . ', cURL ' . $curlError . ').');
        }

        @file_put_contents($cacheFile, json_encode($certificates), LOCK_EX);
        return $certificates;
    }

    private function decodeJsonPart(string $value): ?array
    {
        $decoded = $this->base64UrlDecode($value);
        if ($decoded === false) {
            return null;
        }

        $data = json_decode($decoded, true);
        return is_array($data) ? $data : null;
    }

    private function base64UrlDecode(string $value): string|false
    {
        $remainder = strlen($value) % 4;
        if ($remainder !== 0) {
            $value .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode(strtr($value, '-_', '+/'), true);
    }

    private function isTrue(mixed $value): bool
    {
        return $value === true || $value === 1 || $value === '1' || $value === 'true';
    }
}
