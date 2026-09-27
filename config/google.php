<?php

require_once __DIR__ . '/env.php';

load_local_env(dirname(__DIR__) . '/.env');

function google_client_id(): string
{
    return trim((string) (getenv('GOOGLE_CLIENT_ID') ?: ''));
}

function google_client_secret(): string
{
    return trim((string) (getenv('GOOGLE_CLIENT_SECRET') ?: ''));
}

function google_redirect_uri(): string
{
    return rtrim(trim((string) (getenv('GOOGLE_REDIRECT_URI') ?: '')), '/');
}

function google_ca_bundle(): ?string
{
    $configuredPath = trim((string) (getenv('GOOGLE_CA_BUNDLE') ?: ''));
    if ($configuredPath !== '' && is_readable($configuredPath)) {
        return $configuredPath;
    }

    // Standalone PHP on Windows often has no php.ini CA path. Reuse Git's
    // maintained Mozilla CA bundle when it is available locally.
    $windowsGitBundle = 'C:\\Program Files\\Git\\mingw64\\etc\\ssl\\certs\\ca-bundle.crt';
    return is_readable($windowsGitBundle) ? $windowsGitBundle : null;
}

function google_oauth_is_configured(): bool
{
    return google_client_id() !== '' && google_client_secret() !== '';
}
