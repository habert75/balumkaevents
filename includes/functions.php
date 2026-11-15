<?php
/**
 * BALUMUKA EVENTS - Helper Functions
 */

if (!defined('BALUMKA_ACCESS')) {
    die('Direct access not permitted');
}

/**
 * Sanitize input data
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate URL-friendly slug
 */
function generateSlug($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'event-' . time() : $text;
}

/**
 * Format date for display
 */
function formatDate($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}

/**
 * Format date for event cards (e.g., "15 SEP")
 */
function formatEventDate($date) {
    return [
        'day' => date('d', strtotime($date)),
        'month' => strtoupper(date('M', strtotime($date)))
    ];
}

/**
 * Get time ago string
 */
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;
    
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    
    return date('M d, Y', $time);
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_username']);
}

/**
 * Require login (redirect if not logged in)
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/admin/login.php');
        exit;
    }
}

/**
 * Get current admin user
 */
function getCurrentAdmin() {
    if (!isLoggedIn()) return null;
    
    $db = getDB();
    $stmt = $db->prepare("SELECT id, username, email, full_name FROM admin_users WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    return $stmt->fetch();
}

/**
 * Logout user
 */
function logout() {
    session_unset();
    session_destroy();
    header('Location: ' . SITE_URL . '/admin/login.php');
    exit;
}

/**
 * Flash message system
 */
function setFlash($type, $message) {
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (!isset($_SESSION['flash'])) return [];
    $messages = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $messages;
}

/**
 * Redirect helper
 */
function redirect($url, $message = null, $type = 'success') {
    if ($message) setFlash($type, $message);
    header('Location: ' . $url);
    exit;
}

/**
 * Upload image file
 */
function uploadImage($file, $oldImage = null) {
    // Check if file was uploaded
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return $oldImage; // Keep old image if no new one uploaded
    }
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE => 'The image exceeds the server upload_max_filesize limit (' . ini_get('upload_max_filesize') . ').',
            UPLOAD_ERR_FORM_SIZE => 'The image exceeds the maximum size allowed by the form.',
            UPLOAD_ERR_PARTIAL => 'The image was only partially uploaded. Please try again.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server is missing a temporary folder for uploads.',
            UPLOAD_ERR_CANT_WRITE => 'Server failed to write the uploaded file to disk.',
            UPLOAD_ERR_EXTENSION => 'A server extension stopped the file upload.',
        ];
        throw new Exception($uploadErrors[$file['error']] ?? 'File upload error: ' . $file['error']);
    }
    
    // Check file size
    if ($file['size'] > MAX_FILE_SIZE) {
        throw new Exception('File size exceeds maximum allowed size of ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB');
    }
    
    // Get file extension
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    // Check file extension
    if (!in_array($extension, ALLOWED_EXTENSIONS)) {
        throw new Exception('Invalid file type. Allowed types: ' . implode(', ', ALLOWED_EXTENSIONS));
    }
    
    // Generate unique filename
    $filename = uniqid('event_') . '_' . time() . '.' . $extension;
    $targetPath = UPLOAD_DIR . $filename;
    
    // Create upload directory if it doesn't exist
    if (!file_exists(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        throw new Exception('Failed to move uploaded file');
    }
    
    // Delete old image if exists
    if ($oldImage && file_exists(UPLOAD_DIR . $oldImage)) {
        unlink(UPLOAD_DIR . $oldImage);
    }
    
    return $filename;
}

/**
 * Delete image file
 */
function deleteImage($filename) {
    if ($filename && file_exists(UPLOAD_DIR . $filename)) {
        return unlink(UPLOAD_DIR . $filename);
    }
    return false;
}

/**
 * Get event image URL
 */
function getEventImageUrl($image) {
    if (empty($image)) {
        return SITE_URL . '/mockup/images/default-event.jpg';
    }
    return UPLOAD_URL . $image;
}

/**
 * Pagination helper
 */
function paginate($total, $perPage = 10, $page = 1) {
    $totalPages = ceil($total / $perPage);
    $page = max(1, min($page, $totalPages));
    $offset = ($page - 1) * $perPage;
    
    return [
        'total' => $total,
        'per_page' => $perPage,
        'current_page' => $page,
        'total_pages' => $totalPages,
        'offset' => $offset,
        'has_prev' => $page > 1,
        'has_next' => $page < $totalPages
    ];
}

/**
 * Get events with filters
 */
function getEvents($filters = []) {
    $db = getDB();
    
    $sql = "SELECT * FROM events WHERE 1=1";
    $params = [];
    
    // Filter by status
    if (!empty($filters['status'])) {
        $sql .= " AND status = ?";
        $params[] = $filters['status'];
    }
    
    // Date-driven filters so listings never depend on a manually maintained status
    if (!empty($filters['when']) && in_array($filters['when'], ['upcoming', 'past'], true)) {
        $today = date('Y-m-d');
        if ($filters['when'] === 'upcoming') {
            $sql .= " AND date >= ? AND status NOT IN ('past', 'cancelled')";
        } else {
            $sql .= " AND (date < ? OR status = 'past') AND status <> 'cancelled'";
        }
        $params[] = $today;
    }
    
    // Filter by category
    if (!empty($filters['category'])) {
        $sql .= " AND category = ?";
        $params[] = $filters['category'];
    }
    
    // Filter by featured
    if (isset($filters['featured'])) {
        $sql .= " AND featured = ?";
        $params[] = $filters['featured'];
    }
    
    // Search by title
    if (!empty($filters['search'])) {
        $sql .= " AND (title LIKE ? OR description LIKE ?)";
        $search = '%' . $filters['search'] . '%';
        $params[] = $search;
        $params[] = $search;
    }
    
    // Order by
    $allowedOrderBy = ['date', 'title', 'created_at', 'id', 'status', 'category'];
    $orderBy = in_array($filters['order_by'] ?? 'date', $allowedOrderBy, true) ? ($filters['order_by'] ?? 'date') : 'date';
    $orderDir = strtoupper($filters['order_dir'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';
    $sql .= " ORDER BY {$orderBy} {$orderDir}";
    
    // Limit
    if (isset($filters['limit'])) {
        $sql .= " LIMIT " . (int)$filters['limit'];
        if (isset($filters['offset'])) {
            $sql .= " OFFSET " . (int)$filters['offset'];
        }
    }
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Get single event
 */
function getEvent($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Get event by slug
 */
function getEventBySlug($slug) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM events WHERE slug = ?");
    $stmt->execute([$slug]);
    return $stmt->fetch();
}

/**
 * Count events
 */
function countEvents($filters = []) {
    $db = getDB();
    
    $sql = "SELECT COUNT(*) FROM events WHERE 1=1";
    $params = [];
    
    if (!empty($filters['status'])) {
        $sql .= " AND status = ?";
        $params[] = $filters['status'];
    }
    
    if (!empty($filters['category'])) {
        $sql .= " AND category = ?";
        $params[] = $filters['category'];
    }
    
    if (!empty($filters['search'])) {
        $sql .= " AND (title LIKE ? OR description LIKE ?)";
        $search = '%' . $filters['search'] . '%';
        $params[] = $search;
        $params[] = $search;
    }
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

/**
 * Escape output for HTML
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Check if date is in the future
 */
function isFutureDate($date) {
    return strtotime($date) > time();
}

/**
 * Generate a short unique confirmation code for a registration
 */
function generateConfirmationCode() {
    return strtoupper(bin2hex(random_bytes(4)));
}

/**
 * Send guest list confirmation email via PHP mail()
 * Note: on local XAMPP, mail() requires sendmail/SMTP to be configured to actually deliver.
 */
function sendGuestListConfirmationEmail($toEmail, $fullName, $event, $guests, $confirmationCode, $unsubscribeUrl = null) {
    $eventTitle = $event['title'] ?? 'the event';
    $eventDate = !empty($event['date']) ? formatDate($event['date'], 'l, j F Y') : 'TBA';
    $eventTime = $event['time'] ?? 'TBA';
    $eventLocation = $event['location'] ?? 'TBA';

    $subject = "You're on the guest list - " . $eventTitle;

    $body = '<div style="font-family: Arial, sans-serif; color:#222; max-width:500px;">'
        . '<h2 style="color:#FF6B35;">You\'re on the list, ' . e($fullName) . '!</h2>'
        . '<p>Thanks for joining the guest list for <strong>' . e($eventTitle) . '</strong>.</p>'
        . '<table cellpadding="4" style="margin:15px 0;">'
        . '<tr><td><strong>Date:</strong></td><td>' . e($eventDate) . '</td></tr>'
        . '<tr><td><strong>Time:</strong></td><td>' . e($eventTime) . '</td></tr>'
        . '<tr><td><strong>Location:</strong></td><td>' . e($eventLocation) . '</td></tr>'
        . '<tr><td><strong>Guests:</strong></td><td>' . (int)$guests . '</td></tr>'
        . '<tr><td><strong>Confirmation code:</strong></td><td>' . e($confirmationCode) . '</td></tr>'
        . '</table>'
        . '<p>Please keep this email or your confirmation code handy for entry.</p>'
        . '<p>See you there!<br>' . e(SITE_NAME) . '</p>'
        . '<p style="font-size:12px;color:#777;">We use your details only to manage the guest list for this event and delete them ' . (int)DATA_RETENTION_MONTHS . ' months after the event. '
        . 'Privacy policy: ' . e(SITE_URL . '/privacy.php') . '<br>To have your data deleted, email ' . e(PRIVACY_CONTACT_EMAIL) . '.'
        . ($unsubscribeUrl ? '<br>Newsletter: <a href="' . e($unsubscribeUrl) . '">unsubscribe</a> at any time.' : '')
        . '</p>'
        . '</div>';

    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: " . SITE_NAME . " <" . ADMIN_EMAIL . ">\r\n";
    $headers .= "Reply-To: " . ADMIN_EMAIL . "\r\n";

    $sent = @mail($toEmail, $subject, $body, $headers);
    if (!$sent) {
        error_log('sendGuestListConfirmationEmail: mail() returned false for ' . $toEmail);
    }
    return $sent;
}

/**
 * Get the next upcoming event (earliest future/today date), or null
 */
function getNextUpcomingEvent() {
    $events = getEvents(['when' => 'upcoming', 'order_by' => 'date', 'order_dir' => 'ASC', 'limit' => 1]);
    return $events[0] ?? null;
}

/**
 * Mark every event whose date has passed as 'past' (cancelled events are left alone)
 */
function syncPastEventStatuses() {
    try {
        $stmt = getDB()->prepare("UPDATE events SET status = 'past' WHERE date < ? AND status IN ('upcoming', 'ongoing')");
        $stmt->execute([date('Y-m-d')]);
    } catch (Exception $e) {
        error_log('Event status sync failed: ' . $e->getMessage());
    }
}

/**
 * Auto-update event status based on date
 */
function updateEventStatus($eventId) {
    $db = getDB();
    $event = getEvent($eventId);
    
    if (!$event) return;
    
    $today = date('Y-m-d');
    $eventDate = $event['date'];
    
    if ($eventDate < $today && $event['status'] === 'upcoming') {
        $stmt = $db->prepare("UPDATE events SET status = 'past' WHERE id = ?");
        $stmt->execute([$eventId]);
    }
}

/**
 * Make sure the GDPR consent columns exist (idempotent, runs once per request).
 * Returns true when the columns are available.
 */
function ensureGdprSchema() {
    static $ready = null;
    if ($ready !== null) return $ready;

    try {
        $db = getDB();
        $hasColumn = function ($table, $column) use ($db) {
            $stmt = $db->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
            $stmt->execute([$table, $column]);
            return (int)$stmt->fetchColumn() > 0;
        };

        $changes = [
            ['registrations', 'privacy_accepted_at', 'ALTER TABLE registrations ADD COLUMN privacy_accepted_at DATETIME NULL'],
            ['contact_messages', 'privacy_accepted_at', 'ALTER TABLE contact_messages ADD COLUMN privacy_accepted_at DATETIME NULL'],
            ['newsletter_subscribers', 'consent_at', 'ALTER TABLE newsletter_subscribers ADD COLUMN consent_at DATETIME NULL'],
            ['newsletter_subscribers', 'consent_source', 'ALTER TABLE newsletter_subscribers ADD COLUMN consent_source VARCHAR(50) NULL'],
            ['newsletter_subscribers', 'unsubscribed_at', 'ALTER TABLE newsletter_subscribers ADD COLUMN unsubscribed_at DATETIME NULL'],
            ['newsletter_subscribers', 'unsubscribe_token', 'ALTER TABLE newsletter_subscribers ADD COLUMN unsubscribe_token CHAR(64) NULL, ADD INDEX idx_unsubscribe_token (unsubscribe_token)'],
        ];
        foreach ($changes as [$table, $column, $sql]) {
            if (!$hasColumn($table, $column)) {
                $db->exec($sql);
            }
        }

        // Give subscribers that pre-date the unsubscribe feature a token too
        $missing = $db->query("SELECT id FROM newsletter_subscribers WHERE unsubscribe_token IS NULL")->fetchAll(PDO::FETCH_COLUMN);
        if ($missing) {
            $update = $db->prepare("UPDATE newsletter_subscribers SET unsubscribe_token = ? WHERE id = ?");
            foreach ($missing as $id) {
                $update->execute([bin2hex(random_bytes(32)), $id]);
            }
        }
        $ready = true;
    } catch (Exception $e) {
        error_log('ensureGdprSchema failed: ' . $e->getMessage());
        $ready = false;
    }
    return $ready;
}

/**
 * Subscribe (or re-subscribe) an email to the newsletter and record the consent.
 * Returns the unsubscribe token, or null when it could not be generated.
 */
function subscribeNewsletter($email, $source) {
    $db = getDB();

    if (!ensureGdprSchema()) {
        $stmt = $db->prepare("INSERT INTO newsletter_subscribers (email, status) VALUES (?, 'active') ON DUPLICATE KEY UPDATE status = 'active'");
        $stmt->execute([$email]);
        return null;
    }

    $stmt = $db->prepare(
        "INSERT INTO newsletter_subscribers (email, status, consent_at, consent_source, unsubscribe_token)
         VALUES (?, 'active', NOW(), ?, ?)
         ON DUPLICATE KEY UPDATE status = 'active', consent_at = NOW(), consent_source = VALUES(consent_source), unsubscribed_at = NULL"
    );
    $stmt->execute([$email, $source, bin2hex(random_bytes(32))]);

    $stmt = $db->prepare("SELECT unsubscribe_token FROM newsletter_subscribers WHERE email = ?");
    $stmt->execute([$email]);
    $token = $stmt->fetchColumn();
    if (!$token) {
        $token = bin2hex(random_bytes(32));
        $db->prepare("UPDATE newsletter_subscribers SET unsubscribe_token = ? WHERE email = ?")->execute([$token, $email]);
    }
    return $token;
}

function getUnsubscribeUrl($token) {
    return SITE_URL . '/unsubscribe.php?token=' . urlencode($token);
}

/**
 * Unsubscribe by token. Returns true when the token belongs to a subscriber.
 */
function unsubscribeByToken($token) {
    if (!preg_match('/^[a-f0-9]{64}$/', (string)$token) || !ensureGdprSchema()) return false;

    $db = getDB();
    $stmt = $db->prepare("SELECT id FROM newsletter_subscribers WHERE unsubscribe_token = ?");
    $stmt->execute([$token]);
    $id = $stmt->fetchColumn();
    if (!$id) return false;

    $db->prepare("UPDATE newsletter_subscribers SET status = 'unsubscribed', unsubscribed_at = NOW() WHERE id = ?")->execute([$id]);
    return true;
}

/**
 * Delete personal data that has outlived its retention period (DATA_RETENTION_MONTHS):
 * guest list registrations (counted from the event date), contact messages and
 * long-unsubscribed newsletter records. Returns the number of rows removed.
 */
function purgeExpiredData() {
    $cutoff = date('Y-m-d', strtotime('-' . DATA_RETENTION_MONTHS . ' months'));
    $removed = 0;

    try {
        $db = getDB();

        $stmt = $db->prepare("DELETE r FROM registrations r JOIN events e ON r.event_id = e.id WHERE e.date < ?");
        $stmt->execute([$cutoff]);
        $removed += $stmt->rowCount();

        $stmt = $db->prepare("DELETE FROM contact_messages WHERE created_at < ?");
        $stmt->execute([$cutoff]);
        $removed += $stmt->rowCount();

        if (ensureGdprSchema()) {
            $stmt = $db->prepare("DELETE FROM newsletter_subscribers WHERE status = 'unsubscribed' AND COALESCE(unsubscribed_at, subscribed_at) < ?");
            $stmt->execute([$cutoff]);
            $removed += $stmt->rowCount();
        }
    } catch (Exception $e) {
        error_log('purgeExpiredData failed: ' . $e->getMessage());
    }
    return $removed;
}

/**
 * CSRF protection for admin POST actions
 */
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf($token) {
    return !empty($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Admin password reset by email (tokens are stored hashed and expire after 1 hour)
 */
function ensurePasswordResetTable() {
    static $done = false;
    if ($done) return;
    $done = true;
    getDB()->exec("CREATE TABLE IF NOT EXISTS password_resets (
        id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        admin_id INT(11) UNSIGNED NOT NULL,
        token_hash CHAR(64) NOT NULL,
        created_at DATETIME NOT NULL,
        expires_at DATETIME NOT NULL,
        INDEX idx_token_hash (token_hash),
        INDEX idx_admin_id (admin_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

/**
 * Email a reset link to the admin matching the username or email. Gives no feedback
 * about whether the account exists, so it cannot be used to discover usernames.
 */
function requestPasswordReset($identifier) {
    try {
        ensurePasswordResetTable();
        $db = getDB();

        $stmt = $db->prepare("SELECT id, email, full_name FROM admin_users WHERE username = ? OR email = ? LIMIT 1");
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();
        if (!$user || !filter_var($user['email'], FILTER_VALIDATE_EMAIL)) return;

        // At most one reset email per account every 2 minutes
        $stmt = $db->prepare("SELECT COUNT(*) FROM password_resets WHERE admin_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 2 MINUTE)");
        $stmt->execute([$user['id']]);
        if ((int)$stmt->fetchColumn() > 0) return;

        $db->prepare("DELETE FROM password_resets WHERE admin_id = ? OR expires_at < NOW()")->execute([$user['id']]);

        $token = bin2hex(random_bytes(32));
        $db->prepare("INSERT INTO password_resets (admin_id, token_hash, created_at, expires_at) VALUES (?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 1 HOUR))")
            ->execute([$user['id'], hash('sha256', $token)]);

        $link = SITE_URL . '/admin/reset-password.php?token=' . $token;
        $body = '<div style="font-family: Arial, sans-serif; color:#222; max-width:500px;">'
            . '<h2 style="color:#FF6B35;">Reset your admin password</h2>'
            . '<p>Hello ' . e($user['full_name']) . ',</p>'
            . '<p>We received a request to reset the admin password for ' . e(SITE_NAME) . '. '
            . 'Click the button below to choose a new password. The link is valid for 1 hour and can be used once.</p>'
            . '<p><a href="' . e($link) . '" style="background:#FF6B35;color:#fff;padding:12px 24px;border-radius:6px;text-decoration:none;display:inline-block;">Reset password</a></p>'
            . '<p style="font-size:12px;color:#777;">If you did not request this, you can ignore this email; your password stays unchanged.</p>'
            . '</div>';
        $headers = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n"
            . "From: " . SITE_NAME . " <" . ADMIN_EMAIL . ">\r\n";

        if (!@mail($user['email'], 'Reset your admin password - ' . SITE_NAME, $body, $headers)) {
            error_log('requestPasswordReset: mail() returned false for admin id ' . $user['id']);
        }
    } catch (Exception $e) {
        error_log('requestPasswordReset failed: ' . $e->getMessage());
    }
}

/**
 * Returns the admin id for a valid, unexpired reset token, otherwise false
 */
function findValidResetToken($token) {
    if (!preg_match('/^[a-f0-9]{64}$/', (string)$token)) return false;
    try {
        ensurePasswordResetTable();
        $stmt = getDB()->prepare("SELECT admin_id FROM password_resets WHERE token_hash = ? AND expires_at > NOW()");
        $stmt->execute([hash('sha256', $token)]);
        $id = $stmt->fetchColumn();
        return $id ? (int)$id : false;
    } catch (Exception $e) {
        error_log('findValidResetToken failed: ' . $e->getMessage());
        return false;
    }
}

/**
 * Set the new password and invalidate every reset token of that admin
 */
function completePasswordReset($token, $newPassword) {
    $adminId = findValidResetToken($token);
    if (!$adminId) return false;

    $db = getDB();
    $db->prepare("UPDATE admin_users SET password = ? WHERE id = ?")->execute([password_hash($newPassword, PASSWORD_DEFAULT), $adminId]);
    $db->prepare("DELETE FROM password_resets WHERE admin_id = ?")->execute([$adminId]);
    return true;
}
