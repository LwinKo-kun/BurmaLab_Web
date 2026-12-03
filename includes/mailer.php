<?php
function send_verification_email(string $toEmail, string $username, string $rawToken): bool
{
    $apiKey = getenv('BREVO_API_KEY');
    $sender = getenv('MAIL_FROM_EMAIL');
    $appUrl = rtrim(getenv('APP_URL') ?: 'http://localhost:8080', '/');

    if (!$apiKey || !$sender) {
        error_log('BREVO_API_KEY or MAIL_FROM_EMAIL is not configured.');
        return false;
    }

    $verifyUrl = $appUrl . '/verify-email.php?token=' . urlencode($rawToken);
    $safeName  = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');

    $payload = json_encode([
        'sender'      => ['name' => 'BurmaLab', 'email' => $sender],
        'to'          => [['email' => $toEmail, 'name' => $username]],
        'subject'     => 'Verify your BurmaLab account',
        'htmlContent' => "<p>Hi {$safeName},</p>"
                       . "<p>Click below to verify your email address (valid for 24 hours):</p>"
                       . "<p><a href=\"{$verifyUrl}\">Verify Email Address</a></p>",
    ]);

    $ch = curl_init('https://api.brevo.com/v3/smtp/email');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_HTTPHEADER     => [
            'api-key: ' . $apiKey,
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        CURLOPT_POSTFIELDS     => $payload,
    ]);

    curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return $status >= 200 && $status < 300;
}