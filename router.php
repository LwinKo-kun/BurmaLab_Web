<?php
if (!empty($_SERVER['HTTP_HOST'])) {
    $_SERVER['HTTP_HOST'] = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST']);
}
if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
    $_SERVER['HTTPS'] = 'on';
    $_SERVER['SERVER_PORT'] = 443;
}

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$normalized = ltrim($uri, '/');

// Block path traversal, hidden files/directories (.env, .git/*), internal folders, and non-public files
if (
    str_contains($normalized, '..')
    || preg_match('#(^|/)\.#', $normalized) === 1
    || str_starts_with(strtolower($normalized), 'includes/')
    || in_array(strtolower($normalized), ['burmalab.sql', 'dockerfile', 'docker-compose.yml', 'migrate.php', 'readme.md'], true)
) {
    http_response_code(403);
    exit('Forbidden');
}

$requested = __DIR__ . '/' . $normalized;

// Serve static assets directly via PHP's built-in server
if ($normalized !== '' && file_exists($requested) && !is_dir($requested)) {
    $ext = strtolower(pathinfo($requested, PATHINFO_EXTENSION));
    $staticExts = ['css', 'js', 'jpg', 'jpeg', 'png', 'gif', 'svg', 'ico', 'webp', 'woff', 'woff2', 'ttf', 'eot', 'map'];
    if (in_array($ext, $staticExts, true)) {
        return false;
    }
}

$directEndpoints = [
    'oauth-login'        => '/oauth-login.php',
    'oauth-login.php'    => '/oauth-login.php',
    'oauth-callback'     => '/oauth-callback.php',
    'oauth-callback.php' => '/oauth-callback.php',
    'api/progress.php'   => '/api/progress.php',
];

$trimmed = rtrim($normalized, '/');
if (isset($directEndpoints[$trimmed])) {
    require __DIR__ . $directEndpoints[$trimmed];
    exit;
}

$_GET['url'] = $trimmed;
require __DIR__ . '/index.php';