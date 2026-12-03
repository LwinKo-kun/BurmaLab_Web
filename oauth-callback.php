<?php
require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$clientId     = getenv('GOOGLE_CLIENT_ID');
$clientSecret = getenv('GOOGLE_CLIENT_SECRET');

if (!$clientId || !$clientSecret) {
    header('Location: /login?oauth_error=config');
    exit();
}

if (
    empty($_GET['code'])
    || empty($_GET['state'])
    || empty($_SESSION['oauth_state'])
    || !hash_equals($_SESSION['oauth_state'], $_GET['state'])
) {
    header('Location: /login?oauth_error=state');
    exit();
}
unset($_SESSION['oauth_state']);

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$scheme = $isHttps ? 'https' : 'http';
$host   = preg_replace('/:10000$/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
$appUrl = rtrim(getenv('APP_URL') ?: ($scheme . '://' . $host), '/');

// 1. Exchange authorization code for access token
$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_POSTFIELDS     => http_build_query([
        'code'          => $_GET['code'],
        'client_id'     => $clientId,
        'client_secret' => $clientSecret,
        'redirect_uri'  => $appUrl . '/oauth-callback.php',
        'grant_type'    => 'authorization_code',
    ]),
]);
$tokenData = json_decode(curl_exec($ch), true);
curl_close($ch);

if (empty($tokenData['access_token'])) {
    header('Location: /login?oauth_error=token');
    exit();
}

// 2. Fetch verified Google profile
$ch = curl_init('https://openidconnect.googleapis.com/v1/userinfo');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $tokenData['access_token']],
]);
$profile = json_decode(curl_exec($ch), true);
curl_close($ch);

if (empty($profile['email']) || empty($profile['email_verified'])) {
    header('Location: /login?oauth_error=unverified');
    exit();
}

$email    = strtolower(trim($profile['email']));
$username = trim($profile['name'] ?? explode('@', $email)[0]);
$googleId = $profile['sub'];

// 3. Find existing user by email or create new verified user
$stmt = $pdo->prepare('SELECT id, username, email FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    $upd = $pdo->prepare('UPDATE users SET oauth_provider = ?, oauth_id = ?, email_verified_at = COALESCE(email_verified_at, NOW()), verification_token = NULL, verification_expires_at = NULL WHERE id = ?');
    $upd->execute(['google', $googleId, $user['id']]);
    $userId   = (int) $user['id'];
    $username = $user['username'];
} else {
    $ins = $pdo->prepare('INSERT INTO users (username, email, password, oauth_provider, oauth_id, email_verified_at) VALUES (?, ?, NULL, ?, ?, NOW())');
    $ins->execute([$username, $email, 'google', $googleId]);
    $userId = (int) $pdo->lastInsertId();
}

login_user([
    'id'       => $userId,
    'username' => $username,
    'email'    => $email,
]);

// 4. Update daily streak & XP identically to login.php
$today = date('Y-m-d');
$streakStmt = $pdo->prepare('SELECT last_login_date FROM user_streaks WHERE user_id = ?');
$streakStmt->execute([$userId]);
$streak = $streakStmt->fetch();

if (!$streak) {
    $initStreak = $pdo->prepare('INSERT INTO user_streaks (user_id, current_streak, last_login_date, total_xp) VALUES (?, 1, ?, 10)');
    $initStreak->execute([$userId, $today]);
} elseif (!empty($streak['last_login_date']) && $streak['last_login_date'] !== $today) {
    $lastLogin   = new DateTime($streak['last_login_date']);
    $currentDate = new DateTime($today);
    $interval    = $lastLogin->diff($currentDate)->days;

    if ($interval === 1) {
        $updateStreak = $pdo->prepare('UPDATE user_streaks SET current_streak = current_streak + 1, last_login_date = ?, total_xp = total_xp + 10 WHERE user_id = ?');
        $updateStreak->execute([$today, $userId]);
    } elseif ($interval > 1) {
        $updateStreak = $pdo->prepare('UPDATE user_streaks SET current_streak = 1, last_login_date = ? WHERE user_id = ?');
        $updateStreak->execute([$today, $userId]);
    }
}

header('Location: /home');
exit();