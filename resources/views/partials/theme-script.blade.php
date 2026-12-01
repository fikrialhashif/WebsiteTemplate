@php
    $theme = \App\Support\Theme::settings();
@endphp

<style>
    html:root {
        --primary: {{ $theme['primary'] }};
        --primary-foreground: {{ $theme['primary_foreground'] }};
        --secondary: {{ $theme['secondary'] }};
        --secondary-foreground: {{ $theme['secondary_foreground'] }};
        --radius: {{ $theme['radius'] }};
        @foreach (\App\Support\Theme::scale($theme['primary']) as $step => $color)
            --primary-{{ $step }}: {{ $color }};
        @endforeach
        @foreach (\App\Support\Theme::scale($theme['secondary']) as $step => $color)
            --secondary-{{ $step }}: {{ $color }};
        @endforeach
    }

    html.dark {
        --primary: {{ $theme['primary'] }};
        --primary-foreground: {{ $theme['primary_foreground'] }};
        --secondary: {{ $theme['secondary'] }};
        --secondary-foreground: {{ $theme['secondary_foreground'] }};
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
