<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once __DIR__ . '/includes/db.php';

try {
    // 1. Parent `users` table with OAuth columns
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `users` (
            `id` int NOT NULL AUTO_INCREMENT,
            `username` varchar(100) NOT NULL,
            `email` varchar(255) NOT NULL,
            `password` varchar(255) DEFAULT NULL,
            `oauth_provider` varchar(32) DEFAULT NULL,
            `oauth_id` varchar(255) DEFAULT NULL,
            `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `email` (`email`),
            UNIQUE KEY `unique_oauth_account` (`oauth_provider`, `oauth_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // Migrate existing `users` table if created before OAuth columns were added
    $colCheck = $pdo->prepare("
        SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'oauth_provider'
    ");
    $colCheck->execute();
    if ((int) $colCheck->fetchColumn() === 0) {
        $pdo->exec("
            ALTER TABLE `users`
                MODIFY COLUMN `password` varchar(255) DEFAULT NULL,
                ADD COLUMN `oauth_provider` varchar(32) DEFAULT NULL AFTER `password`,
                ADD COLUMN `oauth_id` varchar(255) DEFAULT NULL AFTER `oauth_provider`,
                ADD UNIQUE KEY `unique_oauth_account` (`oauth_provider`, `oauth_id`);
        ");
    }

    // 2. `user_progress` table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `user_progress` (
            `id` int NOT NULL AUTO_INCREMENT,
            `user_id` int NOT NULL,
            `item_type` enum('lab','chapter') NOT NULL,
            `item_identifier` varchar(100) NOT NULL,
            `completed_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `unique_user_item` (`user_id`, `item_type`, `item_identifier`),
            CONSTRAINT `user_progress_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 3. `user_streaks` table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `user_streaks` (
            `user_id` int NOT NULL,
            `current_streak` int DEFAULT '0',
            `last_login_date` date DEFAULT NULL,
            `total_xp` int DEFAULT '0',
            PRIMARY KEY (`user_id`),
            CONSTRAINT `user_streaks_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    echo "Migration completed successfully.\n";
} catch (PDOException $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . "\n");
    exit(1);
}