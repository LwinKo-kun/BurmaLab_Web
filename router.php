<?php
/**
 * router.php – PHP built-in server front controller
 */
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$normalized = ltrim($uri, '/');

// Block sensitive internal files on built-in server
if (
    str_starts_with($normalized, 'includes/')
    || in_array(strtolower($normalized), ['burmalab.sql', 'dockerfile', 'docker-compose.yml'], true)
    || str_starts_with(basename($normalized), '.')
) {
    http_response_code(403);
    exit('Forbidden');
}

$requested = __DIR__ . $uri;

// Serve static assets directly
if ($uri !== '/' && file_exists($requested) && !is_dir($requested)) {
    $ext = strtolower(pathinfo($requested, PATHINFO_EXTENSION));
    $staticExts = ['css', 'js', 'jpg', 'jpeg', 'png', 'gif', 'svg', 'ico', 'webp', 'woff', 'woff2', 'ttf', 'eot', 'map'];
    if (in_array($ext, $staticExts, true)) {
        return false;
    }
}

$_GET['url'] = $normalized;
require __DIR__ . '/index.php';