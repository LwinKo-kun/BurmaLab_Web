<?php
require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/includes/db.php';

$token = trim($_GET['token'] ?? '');
if ($token === '' || !ctype_xdigit($token)) {
    header('Location: /login?verify_error=invalid');
    exit();
}

$tokenHash = hash('sha256', $token);

$stmt = $pdo->prepare('
    SELECT id FROM users
    WHERE verification_token = ?
      AND email_verified_at IS NULL
      AND verification_expires_at > NOW()
    LIMIT 1
');
$stmt->execute([$tokenHash]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: /login?verify_error=expired');
    exit();
}

$upd = $pdo->prepare('
    UPDATE users
    SET email_verified_at = NOW(),
        verification_token = NULL,
        verification_expires_at = NULL
    WHERE id = ?
');
$upd->execute([$user['id']]);

header('Location: /login?verified=1');
exit();