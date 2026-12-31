(function () {
    try {
        var stored = localStorage.getItem('ccsp-theme-mode');
        var mode =
            stored === 'light' || stored === 'dark' || stored === 'system'
                ? stored
                : 'system';

        var resolved = mode;

        if (mode === 'system') {
            resolved =
                window.matchMedia &&
                window.matchMedia('(prefers-color-scheme: dark)').matches
                    ? 'dark'
                    : 'light';
        }

        document.documentElement.setAttribute('data-theme', resolved);
        document.documentElement.setAttribute('data-theme-mode', mode);
        document.documentElement.classList.remove('light', 'dark');
        document.documentElement.classList.add(resolved);
    } catch (e) {
        document.documentElement.setAttribute('data-theme', 'light');
        document.documentElement.setAttribute('data-theme-mode', 'light');
    }
})();