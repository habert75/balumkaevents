<?php
define('BALUMKA_ACCESS', true);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

// Handle contact form submission (AJAX, returns JSON)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    // Hidden honeypot field: real visitors leave it empty
    if (!empty($_POST['website'])) {
        echo json_encode(['success' => true]);
        exit;
    }

    $clean = fn($v) => trim(strip_tags((string)$v));
    $name = $clean($_POST['name'] ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $phone = $clean($_POST['phone'] ?? '');
    $inquiryTypes = [
        'general' => 'General Inquiry', 'partnership' => 'Partnership / Collaboration',
        'artist' => 'Artist / Performer Inquiry', 'sponsorship' => 'Sponsorship Opportunity',
        'venue' => 'Venue Partnership', 'media' => 'Media / Press', 'other' => 'Other',
    ];
    $subject = $inquiryTypes[$_POST['inquiry-type'] ?? ''] ?? '';
    $message = $clean($_POST['message'] ?? '');

    $errors = [];
    if ($name === '') $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if ($subject === '') $errors[] = 'Please select an inquiry type.';
    if ($message === '') $errors[] = 'Message is required.';
    if (!isset($_POST['privacy'])) $errors[] = 'Please confirm that you have read the Privacy Policy.';

    if (!empty($errors)) {
        echo json_encode(['success' => false, 'errors' => $errors]);
        exit;
    }

    try {
        $db = getDB();
        if (ensureGdprSchema()) {
            $stmt = $db->prepare("INSERT INTO contact_messages (name, email, subject, message, phone, privacy_accepted_at) VALUES (?, ?, ?, ?, ?, NOW())");
        } else {
            $stmt = $db->prepare("INSERT INTO contact_messages (name, email, subject, message, phone) VALUES (?, ?, ?, ?, ?)");
        }
        $stmt->execute([$name, $email, $subject, $message, $phone]);

        $headers = "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n"
            . "From: " . SITE_NAME . " <" . ADMIN_EMAIL . ">\r\n"
            . "Reply-To: " . str_replace(["\r", "\n"], '', $email) . "\r\n";
        @mail(ADMIN_EMAIL, 'New contact message: ' . $subject, "From: $name <$email>\nPhone: $phone\n\n" . $message, $headers);

        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        error_log('Contact form submission failed: ' . $e->getMessage());
        echo json_encode(['success' => false, 'errors' => ['Something went wrong. Please try again later or contact us directly.']]);
    }
    exit;
}

$template = file_get_contents(__DIR__ . '/mockup/contact.html');

$template = str_replace(
    ['href="styles.css"', 'href="index.html"', 'href="events.html"', 'href="about.html"', 'href="guestlist.html"', 'href="contact.html"', 'href="privacy.html"', 'href="../assets/fonts/fonts.css"', 'src="script.js"'],
    ['href="mockup/styles.css?v=' . filemtime(__DIR__ . '/mockup/styles.css') . '"', 'href="index.php"', 'href="events.php"', 'href="about.php"', 'href="guestlist.php"', 'href="contact.php"', 'href="privacy.php"', 'href="assets/fonts/fonts.css"', 'src="mockup/script.js?v=' . filemtime(__DIR__ . '/mockup/script.js') . '"'],
    $template
);

// Splice in the shared footer so this page stays in sync with the rest of the site
if (preg_match('/<!-- Footer -->.*?<\/footer>/s', $template, $footerMatch)) {
    ob_start();
    include __DIR__ . '/includes/footer.php';
    $template = str_replace($footerMatch[0], ob_get_clean(), $template);
}

echo $template;