<script>
    (function () {
        try {
            var theme = localStorage.getItem('theme') || 'system';
            var dark = theme === 'dark'
                || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);

            document.documentElement.classList.toggle('dark', dark);
            document.documentElement.dataset.theme = theme;
        } catch (e) {
            // Ignore storage errors; the default light theme still renders.
        }
    })();
</script>
