<?php

/**
 * Return the URL path to the application's root directory.
 *
 * APP_BASE_URL can be set by the web server when automatic detection is not
 * suitable. Otherwise, the path is derived from this project's location under
 * the document root.
 */
function app_base_url(): string
{
    static $baseUrl;

    if ($baseUrl !== null) {
        return $baseUrl;
    }

    $configuredBaseUrl = getenv('APP_BASE_URL');

    if ($configuredBaseUrl !== false) {
        $baseUrl = rtrim($configuredBaseUrl, '/');
        return $baseUrl;
    }

    $projectRoot = str_replace('\\', '/', dirname(__DIR__));
    $documentRoot = isset($_SERVER['DOCUMENT_ROOT'])
        ? str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT']))
        : '';

    $normalizedProjectRoot = strtolower($projectRoot);
    $normalizedDocumentRoot = strtolower(rtrim($documentRoot, '/'));
    $isInsideDocumentRoot = $normalizedDocumentRoot !== ''
        && ($normalizedProjectRoot === $normalizedDocumentRoot
            || str_starts_with($normalizedProjectRoot, $normalizedDocumentRoot . '/'));

    if ($isInsideDocumentRoot) {
        $baseUrl = '/' . trim(substr($projectRoot, strlen($documentRoot)), '/');
        $baseUrl = $baseUrl === '/' ? '' : $baseUrl;
        return $baseUrl;
    }

    $baseUrl = '';
    return $baseUrl;
}

function app_url(string $path = ''): string
{
    $normalizedPath = ltrim($path, '/');

    if ($normalizedPath === '') {
        return app_base_url() . '/';
    }

    return app_base_url() . '/' . $normalizedPath;
}

/** Public storefront URLs; reserve the page key and encode additional values. */
function storefront_url(string $page = 'home', array $params = []): string
{
    unset($params['page']);
    $params = array_filter($params, static fn ($value) => $value !== null);
    if ($page !== 'home') {
        $params = ['page' => $page] + $params;
    }
    $query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    return app_url('index.php') . ($query === '' ? '' : '?' . $query);
}
