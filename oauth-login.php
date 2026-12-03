<?php
require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/includes/auth.php';

if (is_authenticated()) {
    header('Location: /home');
    exit();
}

$clientId = getenv('GOOGLE_CLIENT_ID');
if (!$clientId) {
    header('Location: /login?oauth_error=config');
    exit();
}

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$scheme = $isHttps ? 'https' : 'http';
$host   = preg_replace('/:10000$/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
$appUrl = rtrim(getenv('APP_URL') ?: ($scheme . '://' . $host), '/');

$state = bin2hex(random_bytes(16));
$_SESSION['oauth_state'] = $state;

$params = http_build_query([
    'client_id'     => $clientId,
    'redirect_uri'  => $appUrl . '/oauth-callback.php',
    'response_type' => 'code',
    'scope'         => 'openid email profile',
    'state'         => $state,
    'prompt'        => 'select_account',
]);

header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $params);
exit();