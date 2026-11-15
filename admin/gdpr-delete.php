<?php
/**
 * BALUMUKA EVENTS - Delete personal data (GDPR erasure requests / retention clean-up)
 */
define('BALUMKA_ACCESS', true);
require_once '../includes/config.php';
require_once '../includes/functions.php';

requireLogin();

$targets = [
    'registration' => ['table' => 'registrations', 'back' => 'registrations.php'],
    'message' => ['table' => 'contact_messages', 'back' => 'messages.php'],
    'subscriber' => ['table' => 'newsletter_subscribers', 'back' => 'subscribers.php'],
];

$type = $_POST['type'] ?? '';
$target = $targets[$type] ?? null;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$target || !verifyCsrf($_POST['csrf_token'] ?? '')) {
    redirect(SITE_URL . '/admin/index.php', 'Invalid request.', 'error');
}

$back = SITE_URL . '/admin/' . $target['back'];

try {
    $db = getDB();
    $stmt = $db->prepare("DELETE FROM {$target['table']} WHERE id = ?");
    $stmt->execute([(int)($_POST['id'] ?? 0)]);
    redirect($back, 'Record permanently deleted.', 'success');
} catch (PDOException $e) {
    error_log('gdpr-delete failed: ' . $e->getMessage());
    redirect($back, 'Could not delete the record.', 'error');
}
