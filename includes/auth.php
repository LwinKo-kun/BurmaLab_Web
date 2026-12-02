<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function is_authenticated(): bool
{
    return !empty($_SESSION['user_id']);
}

function require_auth(): void
{
    if (!is_authenticated()) {
        header('Location: /login');
        exit;
    }
}

function require_guest(): void
{
    if (is_authenticated()) {
        header('Location: /home');
        exit;
    }
}

function current_user(): ?array
{
    if (!is_authenticated()) {
        return null;
    }
    return [
        'id'       => (int)($_SESSION['user_id'] ?? 0),
        'username' => (string)($_SESSION['username'] ?? ''),
        'email'    => (string)($_SESSION['email'] ?? ''),
    ];
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']       = (int)$user['id'];
    $_SESSION['username']      = (string)$user['username'];
    $_SESSION['email']         = (string)$user['email'];
    $_SESSION['last_activity'] = time();
    $_SESSION['csrf_token']    = bin2hex(random_bytes(32));
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}
