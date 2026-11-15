<?php
/**
 * BALUMUKA EVENTS - Admin: choose a new password from an emailed reset link
 */
define('BALUMKA_ACCESS', true);
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (isLoggedIn()) {
    redirect(SITE_URL . '/admin/');
}

$token = $_GET['token'] ?? $_POST['token'] ?? '';
$tokenValid = findValidResetToken($token) !== false;
$error = '';

if ($tokenValid && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match';
    } elseif (completePasswordReset($token, $password)) {
        header('Location: ' . SITE_URL . '/admin/login.php?reset=1');
        exit;
    } else {
        $tokenValid = false;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <meta name="referrer" content="no-referrer">
    <title>Choose New Password - BALUMUKA EVENTS</title>
    <link rel="stylesheet" href="../assets/fonts/fonts.css">
    <link rel="stylesheet" href="auth.css">
</head>
<body>
    <div class="login-container">
        <div class="logo">
            <h1>BALUMUKA<span>EVENTS</span></h1>
            <p>Choose a New Password</p>
        </div>

        <?php if (!$tokenValid): ?>
            <div class="error">This reset link is invalid or has expired.</div>
            <div class="back-link">
                <a href="forgot-password.php">Request a new link</a>
            </div>
        <?php else: ?>
            <?php if ($error): ?>
                <div class="error"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <div class="form-group">
                    <label for="password">New Password</label>
                    <input type="password" id="password" name="password" minlength="8" required autofocus>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" minlength="8" required>
                </div>
                <button type="submit" class="btn">Set New Password</button>
            </form>
            <div class="back-link">
                <a href="login.php">← Back to Login</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
