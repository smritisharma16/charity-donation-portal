<?php
require_once __DIR__ . '/includes/auth.php';

// Start secure session before any session access
session_start_secure();

// Only allow POST requests for logout
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html><head><title>Method Not Allowed</title></head><body><h1>405 Method Not Allowed</h1><p>Logout requires a POST request.</p></body></html>';
    exit;
}

// Validate CSRF token
if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    http_response_code(400);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html><head><title>Invalid Request</title></head><body><h1>400 Bad Request</h1><p>Invalid CSRF token. Please try again.</p></body></html>';
    exit;
}

logout_user();

header('Location: /charity_portal/index.php');
exit;