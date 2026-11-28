<?php
/**
 * Safe migration script to add 'donations' table.
 * Run once via CLI: php database/migrate_donations_table.php
 * Or access via browser (then delete this file).
 */
require_once __DIR__ . '/../config/database.php';

if ($mysqli === false) {
    die("Database connection failed.\n");
}

// Check if donations table exists
$check = $mysqli->query("SHOW TABLES LIKE 'donations'");
if ($check && $check->num_rows > 0) {
    echo "Table 'donations' already exists. No action needed.\n";
    $check->close();
    exit(0);
}

echo "Creating 'donations' table...\n";

// Create donations table with FK safeguards:
// - user_id: RESTRICT (never silently delete donation history on user deletion)
// - cause_id: nullable, SET NULL (preserve snapshot on cause deletion)
$sql = "CREATE TABLE `donations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `cause_id` INT UNSIGNED NULL,
    `cause_title` VARCHAR(150) NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `status` ENUM('simulated') NOT NULL DEFAULT 'simulated',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_donations_user` (`user_id`, `created_at`),
    KEY `idx_donations_cause` (`cause_id`),
    CONSTRAINT `fk_donations_user`
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_donations_cause`
        FOREIGN KEY (`cause_id`) REFERENCES `causes`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if ($mysqli->query($sql)) {
    echo "Success: 'donations' table created.\n";
} else {
    echo "Error: " . $mysqli->error . "\n";
    exit(1);
}

$check?->close();
echo "Migration complete.\n";
?>
