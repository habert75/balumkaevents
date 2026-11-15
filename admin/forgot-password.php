<?php
/**
 * BALUMUKA EVENTS - Admin: request a password reset email
 */
define('BALUMKA_ACCESS', true);
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (isLoggedIn()) {
    redirect(SITE_URL . '/admin/');
}

$sent = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    if ($identifier !== '') {
        requestPasswordReset($identifier);
    }
    // Same answer whether or not the account exists
    $sent = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Forgot Password - BALUMUKA EVENTS</title>
    <link rel="stylesheet" href="../assets/fonts/fonts.css">
    <link rel="stylesheet" href="auth.css">
</head>
<body>
    <div class="login-container">
        <div class="logo">
            <h1>BALUMUKA<span>EVENTS</span></h1>
            <p>Reset Password</p>
        </div>

        <?php if ($sent): ?>
            <div class="success">If an account matches, a reset link has been sent to its email address. It is valid for 1 hour.</div>
        <?php else: ?>
            <p class="intro">Enter your username or admin email address and we'll email you a link to choose a new password.</p>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="identifier">Username or Email</label>
                    <input type="text" id="identifier" name="identifier" required autofocus>
                </div>
                <button type="submit" class="btn">Send Reset Link</button>
            </form>
        <?php endif; ?>

        <div class="back-link">
            <a href="login.php">← Back to Login</a>
        </div>
    </div>
</body>
</html>
