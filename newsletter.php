<?php
/**
 * BALUMUKA EVENTS - Newsletter subscription endpoint (AJAX, returns JSON)
 */
define('BALUMKA_ACCESS', true);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'errors' => ['Invalid request.']]);
    exit;
}

// Hidden honeypot field: real visitors leave it empty
if (!empty($_POST['website'])) {
    echo json_encode(['success' => true]);
    exit;
}

$email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$errors = [];
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
if (!isset($_POST['privacy'])) $errors[] = 'Please accept the Privacy Policy.';

if ($errors) {
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

try {
    subscribeNewsletter($email, 'website');
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    error_log('Newsletter subscription failed: ' . $e->getMessage());
    echo json_encode(['success' => false, 'errors' => ['Something went wrong. Please try again later.']]);
}
