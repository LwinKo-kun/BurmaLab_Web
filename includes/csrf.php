<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf_token(?string $token = null): bool
{
    $candidate = $token
        ?? ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

    if (!is_string($candidate) || $candidate === '' || empty($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $candidate);
}

function csrf_require(): void
{
    if (!verify_csrf_token()) {
        http_response_code(403);
        exit('Security token invalid or expired. Please refresh and try again.');
    }
}
