<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/db.php';

function update_user_streak_and_login(PDO $pdo, int $userId): void
{
    $today = date('Y-m-d');

    $stmt = $pdo->prepare('SELECT current_streak, last_login_date, total_xp FROM user_streaks WHERE user_id = ?');
    $stmt->execute([$userId]);
    $streakData = $stmt->fetch();

    if (!$streakData) {
        $insert = $pdo->prepare('INSERT INTO user_streaks (user_id, current_streak, last_login_date, total_xp) VALUES (?, 1, ?, 10)');
        $insert->execute([$userId, $today]);
        return;
    }

    $lastLogin     = (string)($streakData['last_login_date'] ?? '');
    $currentStreak = (int)$streakData['current_streak'];
    $totalXp       = (int)$streakData['total_xp'];

    if ($lastLogin !== $today) {
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $currentStreak = ($lastLogin === $yesterday) ? ($currentStreak + 1) : 1;
        $totalXp += 15;

        $update = $pdo->prepare('UPDATE user_streaks SET current_streak = ?, last_login_date = ?, total_xp = ? WHERE user_id = ?');
        $update->execute([$currentStreak, $today, $totalXp, $userId]);
    }
}

function get_user_stats(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT current_streak, total_xp FROM user_streaks WHERE user_id = ?');
    $stmt->execute([$userId]);
    $stats = $stmt->fetch();

    $completedLabsStmt = $pdo->prepare('SELECT COUNT(*) FROM user_progress WHERE user_id = ? AND item_type = "lab"');
    $completedLabsStmt->execute([$userId]);
    $labsCount = (int)$completedLabsStmt->fetchColumn();

    $completedChaptersStmt = $pdo->prepare('SELECT COUNT(*) FROM user_progress WHERE user_id = ? AND item_type = "chapter"');
    $completedChaptersStmt->execute([$userId]);
    $chaptersCount = (int)$completedChaptersStmt->fetchColumn();

    return [
        'streak'             => (int)($stats['current_streak'] ?? 0),
        'xp'                 => (int)($stats['total_xp'] ?? 0),
        'completed_labs'     => $labsCount,
        'completed_chapters' => $chaptersCount,
    ];
}

function mark_item_completed(PDO $pdo, int $userId, string $itemType, string $itemIdentifier): array
{
    if (!in_array($itemType, ['lab', 'chapter'], true)) {
        return ['success' => false, 'awarded_xp' => 0];
    }

    $itemIdentifier = trim($itemIdentifier);
    if ($itemIdentifier === '' || strlen($itemIdentifier) > 100 || !preg_match('/^[a-z0-9_-]+$/i', $itemIdentifier)) {
        return ['success' => false, 'awarded_xp' => 0];
    }

    try {
        $pdo->beginTransaction();

        // Ensure user_streaks row exists
        $ensure = $pdo->prepare('INSERT IGNORE INTO user_streaks (user_id, current_streak, last_login_date, total_xp) VALUES (?, 1, CURRENT_DATE(), 0)');
        $ensure->execute([$userId]);

        $stmt = $pdo->prepare('INSERT IGNORE INTO user_progress (user_id, item_type, item_identifier) VALUES (?, ?, ?)');
        $stmt->execute([$userId, $itemType, $itemIdentifier]);

        $awardedXp = 0;
        if ($stmt->rowCount() > 0) {
            $awardedXp = ($itemType === 'lab') ? 50 : 20;
            $xpStmt = $pdo->prepare('UPDATE user_streaks SET total_xp = total_xp + ? WHERE user_id = ?');
            $xpStmt->execute([$awardedXp, $userId]);
        }

        $pdo->commit();
        return ['success' => true, 'awarded_xp' => $awardedXp];
    } catch (\Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Progress completion error: ' . $e->getMessage());
        return ['success' => false, 'awarded_xp' => 0];
    }
}

function is_item_completed(PDO $pdo, int $userId, string $itemType, string $itemIdentifier): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM user_progress WHERE user_id = ? AND item_type = ? AND item_identifier = ?');
    $stmt->execute([$userId, $itemType, $itemIdentifier]);
    return (bool)$stmt->fetchColumn();
}

function get_completed_map(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT item_type, item_identifier, completed_at FROM user_progress WHERE user_id = ?');
    $stmt->execute([$userId]);
    $map = ['lab' => [], 'chapter' => []];
    foreach ($stmt->fetchAll() as $row) {
        $map[$row['item_type']][$row['item_identifier']] = $row['completed_at'];
    }
    return $map;
}
