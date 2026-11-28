<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

// Start secure session before any session access
session_start_secure();

// Require admin access
require_admin();

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html><head><title>Method Not Allowed</title></head><body><h1>405 Method Not Allowed</h1><p>Deletion requires a POST request.</p></body></html>';
    exit;
}

// Validate CSRF token
if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    http_response_code(400);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html><head><title>Invalid Request</title></head><body><h1>400 Bad Request</h1><p>Invalid CSRF token. Please try again.</p></body></html>';
    exit;
}

// Validate cause ID
$cause_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($cause_id <= 0) {
    http_response_code(400);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html><head><title>Invalid Request</title></head><body><h1>400 Bad Request</h1><p>Invalid cause ID.</p></body></html>';
    exit;
}

// Delete cause
if ($mysqli !== false) {
    // Check if cause exists first
    $stmt = $mysqli->prepare('SELECT id FROM causes WHERE id = ?');
    $stmt->bind_param('i', $cause_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $stmt->close();
        http_response_code(404);
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!DOCTYPE html><html><head><title>Not Found</title></head><body><h1>404 Not Found</h1><p>Cause not found.</p></body></html>';
        exit;
    }
    $stmt->close();

    // Delete the cause
    $stmt = $mysqli->prepare('DELETE FROM causes WHERE id = ?');
    $stmt->bind_param('i', $cause_id);

    if ($stmt->execute()) {
        header('Location: /charity_portal/admin/causes.php');
        exit;
    } else {
        $stmt->close();
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!DOCTYPE html><html><head><title>Server Error</title></head><body><h1>500 Internal Server Error</h1><p>Failed to delete cause. Please try again.</p></body></html>';
        exit;
    }
} else {
    http_response_code(503);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html><head><title>Service Unavailable</title></head><body><h1>503 Service Unavailable</h1><p>Unable to process request at this time. Please try again later.</p></body></html>';
    exit;
}