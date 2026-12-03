<?php
declare(strict_types=1);
require_once __DIR__ . '/env.php';

if (defined('BURMALAB_BOOTSTRAPPED')) {
    return;
}
define('BURMALAB_BOOTSTRAPPED', true);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Normalize reverse-proxy headers and strip internal container ports (e.g. :10000)
if (!empty($_SERVER['HTTP_HOST'])) {
    $_SERVER['HTTP_HOST'] = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST']);
}

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    || ((int)($_SERVER['HTTP_X_FORWARDED_PORT'] ?? 0) === 443);

if ($isHttps) {
    $_SERVER['HTTPS'] = 'on';
    $_SERVER['SERVER_PORT'] = 443;
}

$scheme = $isHttps ? 'https' : 'http';
$host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$envUrl = rtrim((string)(getenv('APP_URL') ?: ''), '/');

if (!defined('BASE_URL')) {
    define('BASE_URL', $envUrl !== '' ? $envUrl : ($scheme . '://' . $host));
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/db_session.php';

$sessionTtl = 604800; // 7 days
ini_set('session.gc_maxlifetime', (string)$sessionTtl);

if (session_status() === PHP_SESSION_NONE) {
    session_set_save_handler(new DbSessionHandler($pdo, $sessionTtl), true);
    session_name('BURMALAB_SESSID');
    session_set_cookie_params([
        'lifetime' => $sessionTtl,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Rolling 7-day idle expiration
if (!empty($_SESSION['user_id'])) {
    $now = time();
    if (isset($_SESSION['last_activity']) && ($now - (int)$_SESSION['last_activity']) > $sessionTtl) {
        $_SESSION = [];
        session_regenerate_id(true);
    } else {
        $_SESSION['last_activity'] = $now;
        if (!headers_sent()) {
            setcookie(session_name(), session_id(), [
                'expires'  => $now + $sessionTtl,
                'path'     => '/',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }
}

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    if ($isHttps) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function user_preferences(): array
{
    $defaults = [
        'fps_target'      => '60',
        'vector_color'    => 'indigo',
        'telemetry_theme' => 'dark',
        'show_grid'       => true,
        'reduced_motion'  => false,
    ];

    if (!empty($_COOKIE['burmalab_prefs'])) {
        $decoded = json_decode((string)$_COOKIE['burmalab_prefs'], true);
        if (is_array($decoded)) {
            $defaults = array_merge($defaults, array_intersect_key($decoded, $defaults));
        }
    }

    if (!empty($_SESSION['user_prefs']) && is_array($_SESSION['user_prefs'])) {
        $defaults = array_merge($defaults, array_intersect_key($_SESSION['user_prefs'], $defaults));
    }

    return $defaults;
}

function save_user_preferences(array $prefs): array
{
    $clean = [
        'fps_target'      => in_array($prefs['fps_target'] ?? '60', ['60', '30'], true) ? $prefs['fps_target'] : '60',
        'vector_color'    => in_array($prefs['vector_color'] ?? 'indigo', ['indigo', 'emerald', 'amber'], true) ? $prefs['vector_color'] : 'indigo',
        'telemetry_theme' => in_array($prefs['telemetry_theme'] ?? 'dark', ['dark', 'light'], true) ? $prefs['telemetry_theme'] : 'dark',
        'show_grid'       => !empty($prefs['show_grid']),
        'reduced_motion'  => !empty($prefs['reduced_motion']),
    ];

    $_SESSION['user_prefs'] = $clean;
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    if (!headers_sent()) {
        setcookie('burmalab_prefs', json_encode($clean), [
            'expires'  => time() + 86400 * 180,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
    }
    return $clean;
}