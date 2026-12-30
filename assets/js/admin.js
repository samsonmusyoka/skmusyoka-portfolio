/**
 * SK Musyoka — admin panel interactions.
 * Mobile sidebar, delete confirmations, slug generation, character counters
 * and reading-time estimates. No dependencies.
 */
(function () {
    'use strict';

    var doc = document;

    /* ------------------------------------------------------------------
     * Mobile sidebar
     * ---------------------------------------------------------------- */
    var sidebar = doc.getElementById('admin-sidebar');
    var toggle = doc.querySelector('[data-admin-nav-toggle]');
    var backdrop = doc.querySelector('[data-admin-nav-close]');

    function setSidebar(open) {
        if (!sidebar || !toggle) {
            return;
        }
        sidebar.classList.toggle('is-open', open);
        doc.body.classList.toggle('admin-nav-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (backdrop) {
            backdrop.hidden = !open;
        }
    }

    if (toggle && sidebar) {
        toggle.addEventListener('click', function () {
            setSidebar(!sidebar.classList.contains('is-open'));
        });
        if (backdrop) {
            backdrop.addEventListener('click', function () { setSidebar(false); });
        }
        sidebar.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth <= 1040) {
                    setSidebar(false);
                }
            });
        });
        doc.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
                setSidebar(false);
                toggle.focus();
            }
        });
    }

    /* ------------------------------------------------------------------
     * Delete confirmations
     * ---------------------------------------------------------------- */
    doc.querySelectorAll('[data-confirm-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var message = form.getAttribute('data-confirm-form') || 'Are you sure? This cannot be undone.';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    doc.querySelectorAll('[data-confirm]').forEach(function (button) {
        button.addEventListener('click', function (event) {
            var message = button.getAttribute('data-confirm') || 'Are you sure? This cannot be undone.';
            if (!window.confirm(message)) {
                event.preventDefault();
                event.stopPropagation();
            }
        });
    });

    /* ------------------------------------------------------------------
     * Slug auto-generation + live preview
     * ---------------------------------------------------------------- */
    function slugify(value) {
        var text = String(value || '').trim().toLowerCase();
        if (typeof text.normalize === 'function') {
            text = text.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        }
        return text.replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    }

    doc.querySelectorAll('[data-slug-source]').forEach(function (source) {
        var form = source.closest('form');
        if (!form) {
            return;
        }
        var target = form.querySelector('[data-slug-target]');
        if (!target) {
            return;
        }
        var preview = form.querySelector('[data-slug-preview]');

        // Existing slug: treat as manually set so editing a title never changes URLs.
        if (target.value.trim() !== '') {
            target.dataset.touched = '1';
        }

        function updatePreview() {
            if (preview) {
                preview.textContent = target.value.trim() || slugify(source.value) || 'your-slug';
            }
        }

        source.addEventListener('input', function () {
            if (target.dataset.touched !== '1') {
                target.value = slugify(source.value).slice(0, 160);
            }
            updatePreview();
        });

        target.addEventListener('input', function () {
            target.dataset.touched = target.value.trim() === '' ? '' : '1';
            updatePreview();
        });

        updatePreview();
    });

    /* ------------------------------------------------------------------
     * Character counters
     * ---------------------------------------------------------------- */
    doc.querySelectorAll('[data-maxlength]').forEach(function (field) {
        var targetId = field.getAttribute('data-maxlength');
        var counter = targetId ? doc.querySelector('[data-count-for="' + targetId + '"]') : null;
        if (!counter) {
            return;
        }
        function update() {
            counter.textContent = String(field.value.length);
        }
        field.addEventListener('input', update);
        update();
    });

    /* ------------------------------------------------------------------
     * Reading-time estimate (same 200 wpm rule as the PHP renderer)
     * ---------------------------------------------------------------- */
    var readSource = doc.querySelector('[data-readtime-source]');
    var readPreview = doc.querySelector('[data-readtime-preview]');
    if (readSource && readPreview) {
        var updateReadTime = function () {
            var words = readSource.value.trim().split(/\s+/).filter(Boolean).length;
            var minutes = Math.max(1, Math.ceil(words / 200));
            readPreview.textContent = minutes + ' min read (' + words.toLocaleString() + ' words)';
        };
        readSource.addEventListener('input', updateReadTime);
        updateReadTime();
    }
})();
