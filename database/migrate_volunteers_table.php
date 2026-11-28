<?php
/**
 * Safe migration script to add 'volunteers' table.
 * Run once via CLI: php database/migrate_volunteers_table.php
 * Or access via browser (then delete this file).
 */
require_once __DIR__ . '/../config/database.php';

if ($mysqli === false) {
    die("Database connection failed.\n");
}

// Check if volunteers table exists
$check = $mysqli->query("SHOW TABLES LIKE 'volunteers'");
if ($check && $check->num_rows > 0) {
    echo "Table 'volunteers' already exists. No action needed.\n";
    $check->close();
    exit(0);
}

echo "Creating 'volunteers' table...\n";

// Create volunteers table with FK safeguards:
// - user_id: RESTRICT (never silently delete volunteer history on user deletion)
// - UNIQUE KEY on user_id: one application per user
$sql = "CREATE TABLE `volunteers` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `skills` TEXT NOT NULL,
    `availability` TEXT NOT NULL,
    `motivation` TEXT NOT NULL,
    `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_volunteers_user` (`user_id`),
    KEY `idx_volunteers_user` (`user_id`, `created_at`),
    KEY `idx_volunteers_status` (`status`),
    CONSTRAINT `fk_volunteers_user`
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if ($mysqli->query($sql)) {
    echo "Success: 'volunteers' table created.\n";
} else {
    echo "Error: " . $mysqli->error . "\n";
    exit(1);
}

$check?->close();
echo "Migration complete.\n";
?>