/**
 * SK Musyoka — public site interactions.
 *
 * Theme switching, mobile navigation, reveal-on-scroll, 3D card tilt,
 * project category filtering, FAQ accordion, copy/share helpers, back-to-top,
 * reading progress, and contact form submission feedback. No dependencies.
 * Every enhancement degrades gracefully with JavaScript disabled.
 */
(function () {
    'use strict';

    var doc = document;
    var root = doc.documentElement;
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var finePointer = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    /* ------------------------------------------------------------------
     * Theme toggle (persists to localStorage, respects system preference)
     * ---------------------------------------------------------------- */
    var themeButtons = doc.querySelectorAll('[data-theme-toggle]');

    function currentTheme() {
        return root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    }

    function syncThemeButtons() {
        var dark = currentTheme() === 'dark';
        themeButtons.forEach(function (button) {
            button.setAttribute('aria-label', dark ? 'Switch to light theme' : 'Switch to dark theme');
            button.setAttribute('aria-pressed', dark ? 'true' : 'false');
            button.setAttribute('title', dark ? 'Switch to light theme' : 'Switch to dark theme');
        });
    }

    function applyTheme(theme, persist) {
        root.setAttribute('data-theme', theme === 'dark' ? 'dark' : 'light');
        if (persist) {
            try {
                window.localStorage.setItem('skm-theme', theme);
            } catch (e) { /* storage may be unavailable */ }
        }
        syncThemeButtons();
        try {
            window.dispatchEvent(new CustomEvent('skm:themechange', { detail: { theme: theme } }));
        } catch (e) { /* older browsers */ }
    }

    themeButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            applyTheme(currentTheme() === 'dark' ? 'light' : 'dark', true);
        });
    });
    syncThemeButtons();

    if (window.matchMedia) {
        var systemTheme = window.matchMedia('(prefers-color-scheme: dark)');
        if (systemTheme.addEventListener) {
            systemTheme.addEventListener('change', function (event) {
                var saved = null;
                try { saved = window.localStorage.getItem('skm-theme'); } catch (e) { saved = null; }
                if (!saved) {
                    applyTheme(event.matches ? 'dark' : 'light', false);
                }
            });
        }
    }

    /* ------------------------------------------------------------------
     * Mobile navigation
     * ---------------------------------------------------------------- */
    var header = doc.getElementById('site-header');
    var nav = doc.getElementById('site-nav');
    var navToggle = doc.querySelector('[data-nav-toggle]');

    function setNav(open) {
        if (!header || !nav || !navToggle) {
            return;
        }
        header.classList.toggle('is-nav-open', open);
        doc.body.classList.toggle('nav-open', open);
        navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    if (navToggle && nav) {
        navToggle.addEventListener('click', function () {
            setNav(!header.classList.contains('is-nav-open'));
        });

        nav.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                setNav(false);
            });
        });

        doc.addEventListener('click', function (event) {
            if (!header.classList.contains('is-nav-open')) {
                return;
            }
            if (!header.contains(event.target)) {
                setNav(false);
            }
        });

        doc.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && header.classList.contains('is-nav-open')) {
                setNav(false);
                navToggle.focus();
            }
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth > 960) {
                setNav(false);
            }
        });
    }

    /* ------------------------------------------------------------------
     * Header elevation + back-to-top visibility
     * ---------------------------------------------------------------- */
    var backToTop = doc.querySelector('[data-back-to-top]');
    var ticking = false;

    function onScroll() {
        if (ticking) {
            return;
        }
        ticking = true;
        window.requestAnimationFrame(function () {
            var y = window.scrollY || window.pageYOffset || 0;
            if (header) {
                header.classList.toggle('is-scrolled', y > 10);
            }
            if (backToTop) {
                backToTop.classList.toggle('is-visible', y > 640);
            }
            updateReadingProgress(y);
            ticking = false;
        });
    }

    if (backToTop) {
        backToTop.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
        });
    }

    /* ------------------------------------------------------------------
     * Reading progress bar (article pages)
     * ---------------------------------------------------------------- */
    var progressBar = doc.querySelector('[data-reading-progress]');
    var articleContent = doc.querySelector('.article-content');
    var articleEl = doc.querySelector('.article');

    function updateReadingProgress(y) {
        if (!progressBar || !articleContent || !articleEl) {
            return;
        }
        var rect = articleContent.getBoundingClientRect();
        var top = rect.top + y;
        var total = Math.max(1, articleContent.offsetHeight - window.innerHeight * 0.55);
        var progress = Math.max(0, Math.min(1, (y - top + window.innerHeight * 0.35) / total));
        progressBar.style.transform = 'scaleX(' + progress.toFixed(4) + ')';
    }

    /* ------------------------------------------------------------------
     * Reveal on scroll
     * ---------------------------------------------------------------- */
    var revealEls = Array.prototype.slice.call(doc.querySelectorAll('.reveal'));
    if (revealEls.length) {
        if (reduceMotion || !('IntersectionObserver' in window)) {
            revealEls.forEach(function (el) { el.classList.add('is-visible'); });
        } else {
            var revealObserver = new IntersectionObserver(function (entries, observer) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
            revealEls.forEach(function (el) { revealObserver.observe(el); });
        }
    }

    /* ------------------------------------------------------------------
     * Project category filters (client-side on the home page)
     * ---------------------------------------------------------------- */
    doc.querySelectorAll('[data-filter-grid]').forEach(function (grid) {
        var scope = grid.closest('section') || doc;
        var buttons = Array.prototype.slice.call(scope.querySelectorAll('[data-filter]'));
        var cards = Array.prototype.slice.call(grid.querySelectorAll('[data-category]'));
        var empty = scope.querySelector('[data-filter-empty]');

        if (!buttons.length) {
            return;
        }

        function applyFilter(filter) {
            var visible = 0;
            cards.forEach(function (card) {
                var show = filter === 'all' || card.getAttribute('data-category') === filter;
                card.hidden = !show;
                if (show) {
                    visible++;
                    card.classList.add('is-visible');
                }
            });
            buttons.forEach(function (button) {
                var active = button.getAttribute('data-filter') === filter;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            if (empty) {
                empty.hidden = visible !== 0;
            }
        }

        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                applyFilter(button.getAttribute('data-filter') || 'all');
            });
        });
    });

    /* ------------------------------------------------------------------
     * 3D tilt micro-interaction for cards
     * ---------------------------------------------------------------- */
    if (finePointer && !reduceMotion) {
        doc.querySelectorAll('[data-tilt]').forEach(function (card) {
            var frame = null;
            var nextEvent = null;

            function update() {
                frame = null;
                if (!nextEvent) {
                    return;
                }
                var rect = card.getBoundingClientRect();
                if (rect.width <= 0 || rect.height <= 0) {
                    return;
                }
                var px = (nextEvent.clientX - rect.left) / rect.width;
                var py = (nextEvent.clientY - rect.top) / rect.height;
                var rx = (0.5 - py) * 7;
                var ry = (px - 0.5) * 9;
                card.style.setProperty('--rx', rx.toFixed(2) + 'deg');
                card.style.setProperty('--ry', ry.toFixed(2) + 'deg');
                card.style.setProperty('--mx', (px * 100).toFixed(1) + '%');
                card.style.setProperty('--my', (py * 100).toFixed(1) + '%');
            }

            card.addEventListener('pointermove', function (event) {
                if (event.pointerType === 'touch') {
                    return;
                }
                nextEvent = event;
                card.classList.add('is-tilting');
                if (!frame) {
                    frame = window.requestAnimationFrame(update);
                }
            }, { passive: true });

            card.addEventListener('pointerleave', function () {
                nextEvent = null;
                card.classList.remove('is-tilting');
                card.style.removeProperty('--rx');
                card.style.removeProperty('--ry');
                card.style.removeProperty('--mx');
                card.style.removeProperty('--my');
            }, { passive: true });
        });
    }

    /* ------------------------------------------------------------------
     * FAQ accordion (one open item at a time)
     * ---------------------------------------------------------------- */
    doc.querySelectorAll('.faq-list').forEach(function (list) {
        var items = Array.prototype.slice.call(list.querySelectorAll('details.faq-item'));
        items.forEach(function (item) {
            item.addEventListener('toggle', function () {
                if (item.open) {
                    items.forEach(function (other) {
                        if (other !== item) {
                            other.open = false;
                        }
                    });
                }
            });
        });
    });

    /* ------------------------------------------------------------------
     * Flash dismissal
     * ---------------------------------------------------------------- */
    doc.addEventListener('click', function (event) {
        var button = event.target.closest ? event.target.closest('[data-dismiss-flash]') : null;
        if (!button) {
            return;
        }
        var flash = button.closest('.flash, .admin-flash');
        if (flash) {
            flash.remove();
        }
    });

    /* ------------------------------------------------------------------
     * Copy link buttons
     * ---------------------------------------------------------------- */
    function legacyCopy(text) {
        var area = doc.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.opacity = '0';
        doc.body.appendChild(area);
        area.select();
        var ok = false;
        try { ok = doc.execCommand('copy'); } catch (e) { ok = false; }
        doc.body.removeChild(area);
        return ok;
    }

    doc.querySelectorAll('[data-copy-url]').forEach(function (button) {
        button.addEventListener('click', function () {
            var text = button.getAttribute('data-copy-url') || window.location.href;
            var label = button.querySelector('[data-copy-label]');
            var original = label ? label.textContent : '';

            function done(ok) {
                if (!label) {
                    return;
                }
                label.textContent = ok ? 'Copied!' : 'Copy failed';
                window.setTimeout(function () { label.textContent = original; }, 2200);
            }

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(function () { done(true); }).catch(function () { done(legacyCopy(text)); });
            } else {
                done(legacyCopy(text));
            }
        });
    });

    /* ------------------------------------------------------------------
     * Contact form submission feedback
     * ---------------------------------------------------------------- */
    doc.querySelectorAll('[data-contact-form]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var button = form.querySelector('button[type="submit"]');
            form.classList.add('is-submitting');
            form.setAttribute('aria-busy', 'true');
            if (button) {
                var label = button.querySelector('span');
                if (label) {
                    label.textContent = 'Sending…';
                }
                button.disabled = true;
            }
        });
    });

    /* ------------------------------------------------------------------
     * Smooth in-page anchors (respect reduced motion) + scroll listener
     * ---------------------------------------------------------------- */
    doc.querySelectorAll('a[href^="#"]').forEach(function (link) {
        link.addEventListener('click', function (event) {
            var id = link.getAttribute('href');
            if (!id || id === '#') {
                return;
            }
            var target = doc.getElementById(id.slice(1));
            if (!target) {
                return;
            }
            event.preventDefault();
            target.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
            if (target.hasAttribute('tabindex')) {
                target.focus({ preventScroll: true });
            }
            if (history.replaceState) {
                history.replaceState(null, '', id);
            }
        });
    });

    /* ------------------------------------------------------------------
     * Website announcements (dismissible bars + popup dialog)
     * Dismissals are remembered per announcement version in localStorage,
     * using the same keys as the React site at /app/.
     * ---------------------------------------------------------------- */
    function announcementDismissed(key) {
        if (!key) {
            return false;
        }
        try {
            return window.localStorage.getItem(key) === '1';
        } catch (e) {
            return false;
        }
    }

    function rememberAnnouncementDismissal(key) {
        if (!key) {
            return;
        }
        try {
            window.localStorage.setItem(key, '1');
        } catch (e) { /* storage may be unavailable */ }
    }

    doc.querySelectorAll('[data-announcement-bar][data-announcement-key]').forEach(function (bar) {
        var key = bar.getAttribute('data-announcement-key');
        if (announcementDismissed(key)) {
            bar.hidden = true;
        }
        var close = bar.querySelector('[data-announcement-dismiss]');
        if (close) {
            close.addEventListener('click', function () {
                bar.hidden = true;
                rememberAnnouncementDismissal(key);
            });
        }
    });

    var announcementPopup = doc.querySelector('[data-announcement-popup]');
    if (announcementPopup) {
        var popupKey = announcementPopup.getAttribute('data-announcement-key') || '';
        if (!announcementDismissed(popupKey)) {
            if (typeof announcementPopup.showModal === 'function') {
                try {
                    announcementPopup.showModal();
                } catch (e) {
                    announcementPopup.setAttribute('open', '');
                }
            } else {
                announcementPopup.setAttribute('open', '');
            }

            var dismissAnnouncementPopup = function () {
                rememberAnnouncementDismissal(popupKey);
                if (typeof announcementPopup.close === 'function' && announcementPopup.open) {
                    announcementPopup.close();
                } else {
                    announcementPopup.removeAttribute('open');
                }
            };

            announcementPopup.querySelectorAll('[data-announcement-dismiss]').forEach(function (button) {
                button.addEventListener('click', dismissAnnouncementPopup);
            });
            announcementPopup.addEventListener('cancel', function (event) {
                event.preventDefault();
                dismissAnnouncementPopup();
            });
            announcementPopup.addEventListener('click', function (event) {
                if (event.target === announcementPopup) {
                    dismissAnnouncementPopup();
                }
            });
        }
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', function () { updateReadingProgress(window.scrollY || 0); }, { passive: true });
    onScroll();
})();
