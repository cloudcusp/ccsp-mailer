// Tab navigation start 


document.querySelectorAll('.ccspmailer-tab-button').forEach(button => {

    // Ignore integration page tabs entirely it have its own tab switching logic
    if (button.closest('.ccspmailer-integrations-page')) {
        return;
    }

    button.addEventListener('click', function () {
        const tabName = this.dataset.tab;

        document.querySelectorAll('.ccspmailer-tab-button').forEach(btn => {
            btn.classList.remove('is-active');
            btn.setAttribute('aria-selected', 'false');
        });

        document.querySelectorAll('.ccspmailer-tab-panel').forEach(panel => {
            panel.classList.remove('is-active');
        });

        this.classList.add('is-active');
        this.setAttribute('aria-selected', 'true');

        const panel = document.getElementById(
            `ccspmailer-${tabName}-panel`
        );

        if (panel) {
            panel.classList.add('is-active');
        }
    });
});



// tab navigation end


// <!-- ===== NEW: Theme switch & mobile responsive scripts ===== -->

(function() {
    'use strict';

    var STORAGE_KEY = 'ccsp-theme-mode';
    var root = document.documentElement;

    /* ================================================================
       LOGO PRELOAD & SWAP
       ================================================================ */
    var logoImg = document.getElementById('ccsp-header-logo');
    var lightLogoSrc = logoImg ? logoImg.getAttribute('data-light-src') : null;
    var darkLogoSrc = logoImg ? logoImg.getAttribute('data-dark-src') : null;

    // Preload both images immediately on page load
    if (lightLogoSrc) { var preLoadLight = new Image(); preLoadLight.src = lightLogoSrc; }
    if (darkLogoSrc) { var preLoadDark = new Image(); preLoadDark.src = darkLogoSrc; }

    /* ================================================================
       THEME MANAGEMENT
       ================================================================ */

    // Read stored mode from localStorage; default to 'system'
    function getStoredMode() {
        return localStorage.getItem(STORAGE_KEY) || 'system';
    }

    // Resolve actual theme (light/dark) from mode
    function getResolvedTheme(mode) {
        if (mode === 'system') {
            return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        return mode;
    }

    // Apply theme: set data-theme on root + update UI + swap logo
    function applyTheme(mode) {
        var resolved = getResolvedTheme(mode);
        root.setAttribute('data-theme', resolved);
        root.setAttribute('data-theme-mode', mode);
        
        // Remove old theme classes and add the current one
        root.classList.remove('light', 'dark');
        root.classList.add(resolved);

        // Swap Logo Image src based on resolved theme
        if (logoImg) {
            logoImg.src = resolved === 'dark' ? darkLogoSrc : lightLogoSrc;
        }

        // Update trigger icon (only icon shown, no text)
        var trigger = document.getElementById('ccsp-theme-trigger');
        if (trigger) {
            trigger.setAttribute('data-current', mode);
        }

        // Update selected state in dropdown
        var options = document.querySelectorAll('.ccsp-theme-option');
        options.forEach(function(opt) {
            if (opt.getAttribute('data-value') === mode) {
                opt.classList.add('is-selected');
            } else {
                opt.classList.remove('is-selected');
            }
        });
    }

    // Save and apply
    function setTheme(mode) {
        localStorage.setItem(STORAGE_KEY, mode);
        applyTheme(mode);
    }

    // Initialize on load
    applyTheme(getStoredMode());

    // Listen for OS theme changes — only re-apply when in system mode
    var mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
    function onOsThemeChange() {
        if (getStoredMode() === 'system') {
            applyTheme('system');
        }
    }
    if (mediaQuery.addEventListener) {
        mediaQuery.addEventListener('change', onOsThemeChange);
    } else if (mediaQuery.addListener) {
        // Safari < 14 fallback
        mediaQuery.addListener(onOsThemeChange);
    }

    /* ================================================================
       THEME DROPDOWN BEHAVIOUR
       ================================================================ */

    var themeSwitcher  = document.getElementById('ccsp-theme-switcher');
    var themeTrigger   = document.getElementById('ccsp-theme-trigger');
    var themeDropdown  = document.getElementById('ccsp-theme-dropdown');
    var themeOptions   = document.querySelectorAll('.ccsp-theme-option');

    function openThemeDropdown() {
        if (themeSwitcher) themeSwitcher.classList.add('is-open');
        if (themeTrigger) themeTrigger.setAttribute('aria-expanded', 'true');
    }

    function closeThemeDropdown() {
        if (themeSwitcher) themeSwitcher.classList.remove('is-open');
        if (themeTrigger) themeTrigger.setAttribute('aria-expanded', 'false');
    }

    // Toggle dropdown on trigger click
    if (themeTrigger) {
        themeTrigger.addEventListener('click', function(e) {
            e.stopPropagation();
            if (themeSwitcher && themeSwitcher.classList.contains('is-open')) {
                closeThemeDropdown();
            } else {
                openThemeDropdown();
            }
        });

        // Keyboard: Enter / Space / ArrowDown to open, Escape to close
        themeTrigger.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                if (themeSwitcher && themeSwitcher.classList.contains('is-open')) {
                    closeThemeDropdown();
                } else {
                    openThemeDropdown();
                    var first = themeDropdown ? themeDropdown.querySelector('.ccsp-theme-option') : null;
                    if (first) first.focus();
                }
            } else if (e.key === 'Escape') {
                closeThemeDropdown();
            } else if (e.key === 'ArrowDown' && themeSwitcher && themeSwitcher.classList.contains('is-open')) {
                e.preventDefault();
                var first = themeDropdown ? themeDropdown.querySelector('.ccsp-theme-option') : null;
                if (first) first.focus();
            }
        });
    }

    // Click an option to select theme
    themeOptions.forEach(function(option) {
        option.addEventListener('click', function() {
            var value = this.getAttribute('data-value');
            setTheme(value);
            closeThemeDropdown();
            if (themeTrigger) themeTrigger.focus();
        });

        // Keyboard: Enter / Space to select
        option.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                var value = this.getAttribute('data-value');
                setTheme(value);
                closeThemeDropdown();
                if (themeTrigger) themeTrigger.focus();
            }
        });
    });

    // Arrow key navigation within dropdown
    if (themeDropdown) {
        themeDropdown.addEventListener('keydown', function(e) {
            var opts = Array.prototype.slice.call(themeDropdown.querySelectorAll('.ccsp-theme-option'));
            var currentIndex = opts.indexOf(document.activeElement);

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                var nextIndex = (currentIndex + 1) % opts.length;
                opts[nextIndex].focus();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                var prevIndex = (currentIndex - 1 + opts.length) % opts.length;
                opts[prevIndex].focus();
            } else if (e.key === 'Escape') {
                closeThemeDropdown();
                if (themeTrigger) themeTrigger.focus();
            }
        });
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (themeSwitcher && !themeSwitcher.contains(e.target)) {
            closeThemeDropdown();
        }
    });

    /* ================================================================
       MORE DROPDOWN (desktop nav overflow)
       ================================================================ */

    var navMore    = document.getElementById('ccsp-nav-more');
    var moreToggle = navMore ? navMore.querySelector('.ccsp-more-toggle') : null;

    if (moreToggle) {
        moreToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            var isOpen = navMore.classList.contains('is-open');
            if (isOpen) {
                navMore.classList.remove('is-open');
                moreToggle.setAttribute('aria-expanded', 'false');
            } else {
                navMore.classList.add('is-open');
                moreToggle.setAttribute('aria-expanded', 'true');
            }
        });
    }

    // Close More dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (navMore && !navMore.contains(e.target)) {
            navMore.classList.remove('is-open');
            if (moreToggle) moreToggle.setAttribute('aria-expanded', 'false');
        }
    });

    /* ================================================================
       OFF-CANVAS MENU (tablet / mobile)
       ================================================================ */

    var hamburger        = document.getElementById('ccsp-hamburger');
    var offcanvas        = document.getElementById('ccsp-offcanvas');
    var offcanvasOverlay = document.getElementById('ccsp-offcanvas-overlay');
    var offcanvasClose   = document.getElementById('ccsp-offcanvas-close');

    function openOffcanvas() {
        if (offcanvas) {
            offcanvas.classList.add('is-active');
            offcanvas.setAttribute('aria-hidden', 'false');
        }
        if (offcanvasOverlay) offcanvasOverlay.classList.add('is-active');
        if (hamburger) hamburger.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
    }

    function closeOffcanvas() {
        if (offcanvas) {
            offcanvas.classList.remove('is-active');
            offcanvas.setAttribute('aria-hidden', 'true');
        }
        if (offcanvasOverlay) offcanvasOverlay.classList.remove('is-active');
        if (hamburger) hamburger.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    }

    if (hamburger) {
        hamburger.addEventListener('click', openOffcanvas);
    }
    if (offcanvasClose) {
        offcanvasClose.addEventListener('click', closeOffcanvas);
    }
    if (offcanvasOverlay) {
        offcanvasOverlay.addEventListener('click', closeOffcanvas);
    }

    // Close off-canvas when any link inside is clicked
    if (offcanvas) {
        var offcanvasLinks = offcanvas.querySelectorAll('a');
        offcanvasLinks.forEach(function(link) {
            link.addEventListener('click', closeOffcanvas);
        });
    }

    // Global Escape key — closes all open overlays
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            if (offcanvas && offcanvas.classList.contains('is-active')) {
                closeOffcanvas();
            }
            closeThemeDropdown();
            if (navMore) {
                navMore.classList.remove('is-open');
                if (moreToggle) moreToggle.setAttribute('aria-expanded', 'false');
            }
        }
    });

    // Auto-close off-canvas when resizing to desktop
    var resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            if (window.innerWidth >= 1024) {
                closeOffcanvas();
            }
        }, 250);
    });

})();

// <!-- ===== END NEW: Theme switch & mobile responsive scripts ===== -->