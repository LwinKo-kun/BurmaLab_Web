<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/progress.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!verify_csrf_token()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '{}', true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON payload']);
    exit;
}

$itemType       = (string)($data['item_type'] ?? '');
$itemIdentifier = (string)($data['item_identifier'] ?? '');
$userId         = (int)$_SESSION['user_id'];

if ($itemType === '' || $itemIdentifier === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit;
}

$result = mark_item_completed($pdo, $userId, $itemType, $itemIdentifier);
if (!$result['success']) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Unable to record progress']);
    exit;
}

echo json_encode([
    'success'    => true,
    'awarded_xp' => $result['awarded_xp'],
]);
