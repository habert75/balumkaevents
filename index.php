<?php
/**
 * BALUMUKA EVENTS - Homepage
 */
define('BALUMKA_ACCESS', true);
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Get featured events for homepage
syncPastEventStatuses();
$featuredEvents = getEvents(['featured' => 1, 'when' => 'upcoming', 'limit' => 3, 'order_by' => 'date', 'order_dir' => 'ASC']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BALUMUKA EVENTS - African Music • Dance • Culture</title>
    <link rel="stylesheet" href="mockup/styles.css?v=<?= filemtime(__DIR__ . '/mockup/styles.css') ?>">
    <link rel="stylesheet" href="assets/fonts/fonts.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar" id="navbar">
        <div class="container nav-container">
            <div class="logo">
                <a href="index.php">BALUMUKA<span class="logo-accent">EVENTS</span></a>
            </div>
            <div class="nav-toggle" id="navToggle">
                <span></span>
                <span></span>
                <span></span>
            </div>
            <ul class="nav-menu" id="navMenu">
                <li><a href="index.php" class="active">HOME</a></li>
                <li><a href="events.php">EVENTS</a></li>
                <li><a href="about.php">ABOUT US</a></li>
                <li><a href="guestlist.php" class="btn-highlight">GUEST LIST / TICKETS</a></li>
                <li><a href="contact.php">CONTACT</a></li>
            </ul>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-overlay"></div>
        <div class="hero-content">
            <h1 class="hero-title">            Prague Event Agency</h1>
                        <p class="hero-subtitle">Nightlife. Corporate. Weddings. Summer vibes.<br>We don't just party, We rave..</p>
            <div class="hero-buttons">
                <a href="events.php" class="btn btn-primary">UPCOMING EVENTS</a>
                <a href="guestlist.php" class="btn btn-secondary">JOIN GUEST LIST</a>
            </div>
        </div>
        <div class="scroll-indicator">
            <span>SCROLL</span>
            <div class="scroll-line"></div>
        </div>
    </section>

    <!-- Upcoming Events Section -->
    <section class="upcoming-events">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">UPCOMING EVENTS</h2>
                <p class="section-subtitle">Join us for unforgettable experiences</p>
            </div>

            <div class="events-grid">
                <?php if (empty($featuredEvents)): ?>
                    <p style="text-align: center; color: #999; grid-column: 1 / -1;">No upcoming events at the moment. Check back soon!</p>
                <?php else: ?>
                    <?php foreach ($featuredEvents as $index => $event): 
                        $dateInfo = formatEventDate($event['date']);
                        $tagText = $event['hot_tag'] ? 'HOT' : ($event['featured'] ? 'FEATURED' : '');
                        $tagClass = $event['hot_tag'] ? 'hot' : '';
                        $cardClass = ($event['category'] === 'festivals') ? 'featured-large' : '';
                        $delay = $index * 100;
                    ?>
                        <!-- Event Card -->
                        <div class="event-card <?= $cardClass ?>" data-aos="fade-up" data-aos-delay="<?= $delay ?>">
                            <div class="event-image">
                                <?php if ($tagText): ?>
                                    <div class="event-tag <?= $tagClass ?>"><?= e($tagText) ?></div>
                                <?php endif; ?>
                                <?php if ($event['image']): ?>
                                    <img src="<?= getEventImageUrl($event['image']) ?>" alt="<?= e($event['title']) ?>" style="width: 100%; height: 100%; object-fit: cover; border-radius: 15px;">
                                <?php else: ?>
                                    <div class="event-image-placeholder <?= strtolower(str_replace(' ', '-', $event['title'])) ?>"></div>
                                <?php endif; ?>
                            </div>
                            <div class="event-content">
                                <div class="event-date">
                                    <span class="date-day"><?= $dateInfo['day'] ?></span>
                                    <span class="date-month"><?= $dateInfo['month'] ?></span>
                                </div>
                                <div class="event-details">
                                    <h3 class="event-title"><?= e($event['title']) ?></h3>
                                    <div class="event-info">
                                        <span class="event-location">📍 <?= e($event['location']) ?></span>
                                        <?php if ($event['genre']): ?>
                                            <span class="event-genre">🎶 <?= e($event['genre']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="event-description"><?= e($event['description']) ?></p>
                                    <a href="guestlist.php" class="btn btn-small">
                                        <?= $event['category'] === 'festivals' ? 'GET YOUR PASS' : 'JOIN GUEST LIST' ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="section-footer">
                <a href="events.php" class="btn btn-outline">VIEW ALL EVENTS</a>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section class="about-preview">
        <div class="container">
            <div class="about-grid">
                <div class="about-image" data-aos="fade-right">
                    <div class="about-image-placeholder"></div>
                </div>
                <div class="about-content" data-aos="fade-left">
                    <h2 class="section-title">ABOUT BALUMUKA</h2>
                    <p class="about-text">
                        Balumuka Events brings African music, dance and culture to life through unique events and experiences.
                    </p>
                    <p class="about-text">
                        From intimate meet-ups and nightlife parties to major festivals, we connect people through music, movement and culture.
                    </p>
                    <a href="about.php" class="btn btn-outline">LEARN MORE</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Newsletter Section -->
    <section class="newsletter-section">
        <div class="container">
            <div class="newsletter-content">
                <h2>STAY IN THE LOOP</h2>
                <p>Subscribe to our newsletter for event updates and exclusive offers</p>
                <form class="newsletter-form" style="flex-wrap: wrap;" novalidate>
                    <div style="position:absolute; left:-9999px;" aria-hidden="true">
                        <input type="text" name="website" tabindex="-1" autocomplete="off">
                    </div>
                    <input type="email" name="email" placeholder="Your email address" required>
                    <button type="submit" class="btn btn-primary">SUBSCRIBE</button>
                    <label class="newsletter-consent" style="flex-basis: 100%; display: flex; align-items: flex-start; gap: 8px; text-align: left; font-size: 12px; cursor: pointer;">
                        <input type="checkbox" name="privacy" value="1" style="flex: none; width: auto; padding: 0; margin-top: 2px;">
                        <span>I agree to receive the newsletter and have read the <a href="privacy.php" target="_blank" rel="noopener">Privacy Policy</a>. You can unsubscribe at any time.</span>
                    </label>
                    <p class="newsletter-message" role="alert" style="flex-basis: 100%; display: none; font-size: 13px; text-align: left; margin: 0;"></p>
                </form>
            </div>
        </div>
    </section>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script src="mockup/script.js?v=<?= filemtime(__DIR__ . '/mockup/script.js') ?>"></script>
</body>
</html>
