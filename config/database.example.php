<?php
/**
 * Database Configuration - Example Template
 * ==========================================
 *
 * Copy this file to config/database.php and update the credentials
 * for your local development or production environment.
 *
 * IMPORTANT: config/database.php is excluded from version control
 * for security reasons. This example file should be committed to
 * the repository to help users set up their database connection.
 *
 * Default values (localhost, root, empty password) are for a standard
 * local XAMPP setup only. If deploying online, you MUST replace these
 * with the database credentials provided by your hosting provider.
 *
 * Usage:
 *   1. Copy this file: php -r "copy('config/database.example.php', 'config/database.php');"
 *      or manually copy it using your file manager.
 *   2. Update the connection credentials below.
 *   3. Ensure your MySQL/MariaDB user has appropriate permissions.
 */

// Database connection credentials
$host = 'localhost';      // Database server hostname (usually 'localhost' for local dev)
$dbname = 'charity_portal';  // Database name
$user = 'root';           // Database username
$pass = '';               // Database password (empty for default XAMPP)
$charset = 'utf8mb4';     // Character set (do not change)

// Create MySQLi connection
$mysqli = new mysqli($host, $user, $pass, $dbname);

// Check connection - log error but don't expose to visitors
if ($mysqli->connect_error) {
    error_log("Database connection failed: " . $mysqli->connect_error);
    // Return false to indicate connection failure
    $mysqli = false;
} else {
    // Set charset and verify
    if (!$mysqli->set_charset($charset)) {
        error_log("Failed to set charset: " . $mysqli->error);
        $mysqli = false;
    }
}
?>