<?php
/**
 * BALUMUKA EVENTS - Newsletter unsubscribe (link is sent with each newsletter / confirmation email)
 */
define('BALUMKA_ACCESS', true);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$token = $_GET['token'] ?? $_POST['token'] ?? '';
$done = false;
$invalid = false;

// Unsubscribe only on POST so email scanners that pre-fetch links cannot unsubscribe people by accident
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $done = unsubscribeByToken($token);
    $invalid = !$done;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Unsubscribe - BALUMUKA EVENTS</title>
    <link rel="stylesheet" href="mockup/styles.css">
    <link rel="stylesheet" href="assets/fonts/fonts.css">
</head>
<body>
    <section class="page-header">
        <div class="container">
            <h1 class="page-title">NEWSLETTER</h1>
        </div>
    </section>

    <section>
        <div class="legal-content" style="text-align: center;">
            <?php if ($done): ?>
                <h2>YOU'RE UNSUBSCRIBED</h2>
                <p>You will no longer receive our newsletter. Sorry to see you go!</p>
            <?php elseif ($invalid || !preg_match('/^[a-f0-9]{64}$/', (string)$token)): ?>
                <h2>LINK NOT VALID</h2>
                <p>This unsubscribe link is invalid or has expired. Please email
                    <a href="mailto:<?= e(PRIVACY_CONTACT_EMAIL) ?>"><?= e(PRIVACY_CONTACT_EMAIL) ?></a> and we will remove you manually.</p>
            <?php else: ?>
                <h2>UNSUBSCRIBE FROM THE NEWSLETTER?</h2>
                <p>Click the button to stop receiving our newsletter.</p>
                <form method="POST" action="unsubscribe.php">
                    <input type="hidden" name="token" value="<?= e($token) ?>">
                    <button type="submit" class="btn btn-primary">UNSUBSCRIBE</button>
                </form>
            <?php endif; ?>
            <p style="margin-top: 30px;"><a href="index.php">Back to the website</a></p>
        </div>
    </section>
</body>
</html>
