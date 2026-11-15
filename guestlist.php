<?php
define('BALUMKA_ACCESS', true);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

// Handle guest list form submission (AJAX, returns JSON)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $fullName = sanitize($_POST['fullname'] ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $phone = sanitize($_POST['phone'] ?? '');
    $eventId = (int)($_POST['event'] ?? 0);
    $guests = max(1, min(3, (int)($_POST['guests'] ?? 1))); // never trust the client, cap at 3
    $newsletter = isset($_POST['newsletter']);
    $privacyAccepted = isset($_POST['privacy']);

    $errors = [];
    if ($fullName === '') $errors[] = 'Full name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if ($phone === '') $errors[] = 'Phone number is required.';
    if (!$privacyAccepted) $errors[] = 'Please confirm that you have read the Privacy Policy.';

    $event = $eventId > 0 ? getEvent($eventId) : null;
    if (!$event) {
        $errors[] = 'Please select a valid event.';
    } elseif ($event['status'] === 'cancelled' || $event['status'] === 'past' || $event['date'] < date('Y-m-d')) {
        $errors[] = 'This event is no longer open for registration.';
    }

    if (!empty($errors)) {
        echo json_encode(['success' => false, 'errors' => $errors]);
        exit;
    }

    try {
        $db = getDB();
        $confirmationCode = generateConfirmationCode();
        $schemaReady = ensureGdprSchema();

        if ($schemaReady) {
            $stmt = $db->prepare("INSERT INTO registrations (event_id, full_name, email, phone, ticket_type, quantity, payment_status, confirmation_code, privacy_accepted_at) VALUES (?, ?, ?, ?, 'regular', ?, 'pending', ?, NOW())");
        } else {
            $stmt = $db->prepare("INSERT INTO registrations (event_id, full_name, email, phone, ticket_type, quantity, payment_status, confirmation_code) VALUES (?, ?, ?, ?, 'regular', ?, 'pending', ?)");
        }
        $stmt->execute([$eventId, $fullName, $email, $phone, $guests, $confirmationCode]);

        $unsubscribeUrl = null;
        if ($newsletter) {
            $token = subscribeNewsletter($email, 'guestlist');
            $unsubscribeUrl = $token ? getUnsubscribeUrl($token) : null;
        }

        $mailSent = sendGuestListConfirmationEmail($email, $fullName, $event, $guests, $confirmationCode, $unsubscribeUrl);

        $response = ['success' => true];
        // TEMP DEBUG: remove this block once email deliverability is diagnosed
        if (($_GET['debug'] ?? '') === 'balumka2026') {
            $response['debug'] = 'mail_sent=' . var_export($mailSent, true);
        }
        echo json_encode($response);
    } catch (Exception $e) {
        error_log('Guest list submission failed: ' . $e->getMessage());
        $response = ['success' => false, 'errors' => ['Something went wrong. Please try again later.']];
        // TEMP DEBUG: remove this block once the live insert issue is diagnosed
        if (($_GET['debug'] ?? '') === 'balumka2026') {
            $response['debug'] = $e->getMessage();
        }
        echo json_encode($response);
    }
    exit;
}

// Build the "Select Event" dropdown and sidebar from live upcoming events (soonest first)
syncPastEventStatuses();
if (mt_rand(1, 50) === 1) purgeExpiredData(); // routine retention clean-up
$upcomingEvents = getEvents(['when' => 'upcoming', 'order_by' => 'date', 'order_dir' => 'ASC']);
$nextEventId = $upcomingEvents ? (int)$upcomingEvents[0]['id'] : 0;

$eventOptionsHtml = '<option value="">Choose an event...</option>';
foreach ($upcomingEvents as $evt) {
    $label = $evt['title'] . ' - ' . formatDate($evt['date'], 'j F Y');
    $selected = ((int)$evt['id'] === $nextEventId) ? ' selected' : '';
    $eventOptionsHtml .= '<option value="' . (int)$evt['id'] . '"' . $selected . '>' . e($label) . '</option>';
}

$sidebarHtml = '<h3>UPCOMING EVENTS</h3>';
if (empty($upcomingEvents)) {
    $sidebarHtml .= '<p style="color: #999; margin-bottom: 20px;">No upcoming events at the moment. Check back soon!</p>';
}
foreach (array_slice($upcomingEvents, 0, 4) as $i => $evt) {
    $d = formatEventDate($evt['date']);
    $isNext = ($i === 0);
    $sidebarHtml .= '<div class="sidebar-event' . ($isNext ? ' featured' : '') . '">'
        . '<div class="sidebar-date"><span class="date-day">' . $d['day'] . '</span><span class="date-month">' . $d['month'] . '</span></div>'
        . '<div class="sidebar-info">'
        . ($isNext ? '<span class="sidebar-next-label">NEXT EVENT</span>' : '')
        . '<h4>' . e(strtoupper($evt['title'])) . '</h4>'
        . '<p>📍 ' . e($evt['location']) . '</p>'
        . (!empty($evt['genre']) ? '<p>' . ($evt['category'] === 'workshops' ? '💃' : '🎶') . ' ' . e($evt['genre']) . '</p>' : '')
        . '</div></div>';
}

$template = file_get_contents(__DIR__ . '/mockup/guestlist.html');

$template = preg_replace(
    '/<select id="event" name="event" required>.*?<\/select>/s',
    '<select id="event" name="event" required>' . $eventOptionsHtml . '</select>',
    $template
);

$template = preg_replace_callback(
    '/<h3>UPCOMING EVENTS<\/h3>.*?(?=<a href="events\.html" class="btn btn-outline btn-full">)/s',
    function () use ($sidebarHtml) { return $sidebarHtml; },
    $template
);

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