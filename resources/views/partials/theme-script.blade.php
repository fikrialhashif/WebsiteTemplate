@php
    $theme = \App\Support\Theme::settings();
@endphp

<style>
    :root {
        --primary: {{ $theme['primary'] }};
        --primary-foreground: {{ $theme['primary_foreground'] }};
        --secondary: {{ $theme['secondary'] }};
        --secondary-foreground: {{ $theme['secondary_foreground'] }};
        --radius: {{ $theme['radius'] }};
    }
</style>

<script>
    (function () {
        try {
            var serverTheme = @js($theme['mode']);
            var theme = localStorage.getItem('theme') || serverTheme;
            var dark = theme === 'dark'
                || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);

            document.documentElement.classList.toggle('dark', dark);
            document.documentElement.dataset.theme = theme;
        } catch (e) {
            document.documentElement.dataset.theme = @js($theme['mode']);
        }
    })();
</script>
