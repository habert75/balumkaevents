// ===================================
// BALUMUKA EVENTS - MOCKUP JAVASCRIPT
// ===================================

// === NAVIGATION ===
document.addEventListener('DOMContentLoaded', function() {
    const navbar = document.getElementById('navbar');
    const navToggle = document.getElementById('navToggle');
    const navMenu = document.getElementById('navMenu');

    // Sticky Navigation on Scroll
    window.addEventListener('scroll', function() {
        if (window.scrollY > 100) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    });

    // Mobile Menu Toggle
    if (navToggle) {
        navToggle.addEventListener('click', function() {
            navMenu.classList.toggle('active');
            
            // Animate hamburger
            const spans = navToggle.querySelectorAll('span');
            if (navMenu.classList.contains('active')) {
                spans[0].style.transform = 'rotate(45deg) translateY(8px)';
                spans[1].style.opacity = '0';
                spans[2].style.transform = 'rotate(-45deg) translateY(-8px)';
            } else {
                spans[0].style.transform = 'none';
                spans[1].style.opacity = '1';
                spans[2].style.transform = 'none';
            }
        });

        // Close menu when clicking nav links
        const navLinks = document.querySelectorAll('.nav-menu a');
        navLinks.forEach(link => {
            link.addEventListener('click', () => {
                navMenu.classList.remove('active');
                const spans = navToggle.querySelectorAll('span');
                spans[0].style.transform = 'none';
                spans[1].style.opacity = '1';
                spans[2].style.transform = 'none';
            });
        });
    }

    // Smooth Scrolling for Anchor Links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const href = this.getAttribute('href');
            if (href !== '#' && document.querySelector(href)) {
                e.preventDefault();
                document.querySelector(href).scrollIntoView({
                    behavior: 'smooth'
                });
            }
        });
    });

    // === EVENTS FILTER ===
    const filterButtons = document.querySelectorAll('.filter-btn');
    const eventCards = document.querySelectorAll('.event-card');

    filterButtons.forEach(button => {
        button.addEventListener('click', function() {
            // Remove active class from all buttons
            filterButtons.forEach(btn => btn.classList.remove('active'));
            // Add active class to clicked button
            this.classList.add('active');

            const filterValue = this.getAttribute('data-filter');

            eventCards.forEach(card => {
                const categories = card.getAttribute('data-category');
                
                if (filterValue === 'all') {
                    card.style.display = 'block';
                    setTimeout(() => {
                        card.style.opacity = '1';
                        card.style.transform = 'scale(1)';
                    }, 10);
                } else {
                    if (categories && categories.includes(filterValue)) {
                        card.style.display = 'block';
                        setTimeout(() => {
                            card.style.opacity = '1';
                            card.style.transform = 'scale(1)';
                        }, 10);
                    } else {
                        card.style.opacity = '0';
                        card.style.transform = 'scale(0.8)';
                        setTimeout(() => {
                            card.style.display = 'none';
                        }, 300);
                    }
                }
            });
        });
    });

    // === GUEST LIST FORM ===
    const guestlistForm = document.getElementById('guestlistForm');
    const guestsSelect = document.getElementById('guests');
    const groupNotice = document.getElementById('groupNotice');

    if (guestsSelect && groupNotice) {
        guestsSelect.addEventListener('change', function() {
            groupNotice.style.display = this.value === '4+' ? 'block' : 'none';
        });
    }

    const formError = document.getElementById('formError');

    if (guestlistForm) {
        guestlistForm.addEventListener('submit', function(e) {
            e.preventDefault();

            // Group bookings (4+) are arranged via DM/WhatsApp instead of this form
            if (guestsSelect && guestsSelect.value === '4+') {
                groupNotice.style.display = 'block';
                groupNotice.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }

            const submitBtn = guestlistForm.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.textContent = 'SUBMITTING...';
            if (formError) formError.style.display = 'none';

            fetch(window.location.href, {
                method: 'POST',
                body: new FormData(guestlistForm),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        guestlistForm.style.display = 'none';
                        document.getElementById('formSuccess').style.display = 'block';
                        document.getElementById('formSuccess').scrollIntoView({
                            behavior: 'smooth',
                            block: 'center'
                        });
                    } else if (formError) {
                        formError.textContent = (data.errors || ['Something went wrong. Please try again.']).join(' ');
                        formError.style.display = 'block';
                        submitBtn.disabled = false;
                        submitBtn.textContent = originalBtnText;
                    }
                })
                .catch(() => {
                    if (formError) {
                        formError.textContent = 'Network error. Please try again or contact us directly.';
                        formError.style.display = 'block';
                    }
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalBtnText;
                });
        });
    }

    // === CONTACT FORM ===
    const contactForm = document.getElementById('contactForm');
    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const submitBtn = contactForm.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn.textContent;
            const contactError = document.getElementById('contactError');
            submitBtn.disabled = true;
            submitBtn.textContent = 'SENDING...';
            if (contactError) contactError.style.display = 'none';

            const showError = (text) => {
                if (contactError) {
                    contactError.textContent = text;
                    contactError.style.display = 'block';
                }
                submitBtn.disabled = false;
                submitBtn.textContent = originalBtnText;
            };

            fetch(window.location.href, {
                method: 'POST',
                body: new FormData(contactForm),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        contactForm.style.display = 'none';
                        const success = document.getElementById('contactSuccess');
                        success.style.display = 'block';
                        success.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    } else {
                        showError((data.errors || ['Something went wrong. Please try again.']).join(' '));
                    }
                })
                .catch(() => showError('Network error. Please try again or contact us directly.'));
        });
    }

    // === NEWSLETTER FORM ===
    const newsletterForm = document.querySelector('.newsletter-form');
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const emailInput = this.querySelector('input[type="email"]');
            const consentBox = this.querySelector('input[name="privacy"]');
            const message = this.querySelector('.newsletter-message');
            const button = this.querySelector('button');
            const originalText = button.textContent;

            const showMessage = (text, isError) => {
                if (!message) return;
                message.textContent = text;
                message.style.color = isError ? '#ff8080' : '#fff';
                message.style.display = text ? 'block' : 'none';
            };
            showMessage('', false);

            if (!emailInput.value.trim() || !emailInput.checkValidity()) {
                showMessage('Please enter a valid email address.', true);
                emailInput.focus();
                return;
            }
            if (consentBox && !consentBox.checked) {
                showMessage('Please tick the box to agree to the Privacy Policy before subscribing.', true);
                return;
            }

            button.disabled = true;
            button.textContent = 'SUBSCRIBING...';

            const finish = (label, ok, text) => {
                button.textContent = label;
                showMessage(text, !ok);
                setTimeout(() => {
                    button.textContent = originalText;
                    button.disabled = false;
                    if (ok) {
                        newsletterForm.reset();
                        showMessage('', false);
                    }
                }, 3000);
            };

            fetch('newsletter.php', {
                method: 'POST',
                body: new FormData(newsletterForm),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        finish('SUBSCRIBED!', true, 'Thank you for subscribing!');
                    } else {
                        finish(originalText, false, (data.errors || ['Something went wrong. Please try again.']).join(' '));
                    }
                })
                .catch(() => finish(originalText, false, 'Network error. Please try again.'));
        });
    }

    // === ANIMATION ON SCROLL ===
    const animateOnScroll = () => {
        const elements = document.querySelectorAll('[data-aos]');
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        });

        elements.forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(30px)';
            el.style.transition = 'all 0.8s ease';
            observer.observe(el);
        });
    };

    animateOnScroll();

    // === EVENT CARD HOVER EFFECTS ===
    const cards = document.querySelectorAll('.event-card');
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-10px) scale(1.02)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });

    // === PARALLAX EFFECT FOR HERO ===
    const hero = document.querySelector('.hero');
    if (hero) {
        window.addEventListener('scroll', () => {
            const scrolled = window.pageYOffset;
            const heroContent = hero.querySelector('.hero-content');
            if (heroContent) {
                heroContent.style.transform = `translateY(${scrolled * 0.5}px)`;
                heroContent.style.opacity = 1 - (scrolled * 0.002);
            }
        });
    }

    // === STATS COUNTER ANIMATION ===
    const stats = document.querySelectorAll('.stat-number');
    const animateStats = () => {
        stats.forEach(stat => {
            const target = stat.textContent;
            const isNumber = /^\d+/.test(target);
            
            if (isNumber) {
                const num = parseInt(target);
                const duration = 2000;
                const increment = num / (duration / 16);
                let current = 0;
                
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            const timer = setInterval(() => {
                                current += increment;
                                if (current >= num) {
                                    stat.textContent = target;
                                    clearInterval(timer);
                                } else {
                                    stat.textContent = Math.floor(current) + target.replace(/^\d+/, '');
                                }
                            }, 16);
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.5 });
                
                observer.observe(stat);
            }
        });
    };

    animateStats();

    // === GALLERY LIGHTBOX (Simple Implementation) ===
    const galleryItems = document.querySelectorAll('.gallery-item');
    galleryItems.forEach(item => {
        item.addEventListener('click', function() {
            // Create lightbox overlay
            const lightbox = document.createElement('div');
            lightbox.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.95);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 10000;
                cursor: pointer;
            `;
            
            const content = document.createElement('div');
            content.style.cssText = `
                max-width: 90%;
                max-height: 90%;
                padding: 20px;
                text-align: center;
            `;
            
            const message = document.createElement('p');
            message.textContent = 'Gallery image would appear here in full size';
            message.style.cssText = 'color: white; font-size: 24px;';
            
            content.appendChild(message);
            lightbox.appendChild(content);
            document.body.appendChild(lightbox);
            
            // Close on click
            lightbox.addEventListener('click', () => {
                document.body.removeChild(lightbox);
            });
        });
    });

    // === LOADING ANIMATION ===
    window.addEventListener('load', () => {
        document.body.style.opacity = '0';
        setTimeout(() => {
            document.body.style.transition = 'opacity 0.5s ease';
            document.body.style.opacity = '1';
        }, 100);
    });

    // === FORM VALIDATION ENHANCEMENT ===
    const allForms = document.querySelectorAll('form');
    allForms.forEach(form => {
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            input.addEventListener('invalid', (e) => {
                e.preventDefault();
                input.style.borderColor = '#FF6B35';
            });
            
            input.addEventListener('input', () => {
                input.style.borderColor = 'transparent';
            });
        });
    });

    // === DETECT IF USER IS ON MOBILE ===
    const isMobile = () => {
        return /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
    };

    if (isMobile()) {
        document.body.classList.add('mobile');
    }

    // === LOG INITIALIZATION ===
    console.log('%c🎉 BALUMUKA EVENTS - Website Loaded Successfully! 🎉', 'color: #FF6B35; font-size: 16px; font-weight: bold;');
    console.log('%cExperience Africa. Live the Culture.', 'color: #FFB627; font-size: 14px;');
});

// === UTILITY FUNCTIONS ===

// Debounce function for scroll events
function debounce(func, wait = 10, immediate = true) {
    let timeout;
    return function() {
        const context = this, args = arguments;
        const later = function() {
            timeout = null;
            if (!immediate) func.apply(context, args);
        };
        const callNow = immediate && !timeout;
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
        if (callNow) func.apply(context, args);
    };
}

// Smooth scroll to top
function scrollToTop() {
    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
}

// Add to top button if user scrolls down
window.addEventListener('scroll', debounce(() => {
    if (window.pageYOffset > 500 && !document.querySelector('.scroll-to-top')) {
        const scrollBtn = document.createElement('button');
        scrollBtn.className = 'scroll-to-top';
        scrollBtn.innerHTML = '↑';
        scrollBtn.style.cssText = `
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #FF6B35, #FFB627);
            color: white;
            border: none;
            font-size: 24px;
            cursor: pointer;
            z-index: 999;
            transition: all 0.3s ease;
            box-shadow: 0 5px 20px rgba(255, 107, 53, 0.4);
        `;
        
        scrollBtn.addEventListener('mouseenter', () => {
            scrollBtn.style.transform = 'translateY(-5px)';
        });
        
        scrollBtn.addEventListener('mouseleave', () => {
            scrollBtn.style.transform = 'translateY(0)';
        });
        
        scrollBtn.addEventListener('click', scrollToTop);
        document.body.appendChild(scrollBtn);
    } else if (window.pageYOffset < 500) {
        const scrollBtn = document.querySelector('.scroll-to-top');
        if (scrollBtn) {
            scrollBtn.remove();
        }
    }
}));
