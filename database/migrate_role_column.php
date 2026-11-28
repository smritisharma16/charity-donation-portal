<?php
/**
 * Safe migration script to add 'role' column to users table.
 * Run once via CLI: php database/migrate_role_column.php
 * Or access via browser (then delete this file).
 */
require_once __DIR__ . '/../config/database.php';

if ($mysqli === false) {
    die("Database connection failed.\n");
}

// Check if role column exists
$check = $mysqli->query("SHOW COLUMNS FROM `users` LIKE 'role'");
if ($check && $check->num_rows > 0) {
    echo "Column 'role' already exists. No action needed.\n";
    $check->close();
    exit(0);
}

echo "Adding 'role' column to users table...\n";

// Add role column with default 'user'
$sql = "ALTER TABLE `users` ADD COLUMN `role` ENUM('user','admin') NOT NULL DEFAULT 'user' AFTER `password`";

if ($mysqli->query($sql)) {
    echo "Success: 'role' column added with default 'user'.\n";

    // Verify all existing users have role set
    $verify = $mysqli->query("SELECT COUNT(*) as cnt FROM `users` WHERE `role` IS NULL OR `role` = ''");
    if ($verify) {
        $row = $verify->fetch_assoc();
        if ($row['cnt'] > 0) {
            echo "Warning: {$row['cnt']} users have empty role. Updating...\n";
            $mysqli->query("UPDATE `users` SET `role` = 'user' WHERE `role` IS NULL OR `role` = ''");
        }
        $verify->close();
    }

    // Show final state
    $result = $mysqli->query("SELECT id, name, email, role FROM `users`");
    if ($result) {
        echo "\nCurrent users:\n";
        while ($row = $result->fetch_assoc()) {
            echo "  ID {$row['id']}: {$row['name']} ({$row['email']}) - role: {$row['role']}\n";
        }
        $result->close();
    }
} else {
    echo "Error: " . $mysqli->error . "\n";
    exit(1);
}

$check?->close();
echo "\nMigration complete. You may delete this file.\n";