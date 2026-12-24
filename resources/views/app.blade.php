<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script nonce="{{ Vite::cspNonce() }}">
            (function() {
                const appearance = @js($appearance ?? 'system');

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }
        </style>

        <link rel="icon" href="/favicon.ico" sizes="32x32">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        @php($public = in_array($page['component'], ['welcome', 'rules', 'legal'], true))
        <x-inertia::head>
            <title>{{ $public ? __("meta.{$page['component']}.title") : config('app.name') }}</title>
        </x-inertia::head>
        @if ($public)
            @php($url = rtrim(config('app.url'), '/').'/'.ltrim(request()->path(), '/'))
            <meta name="description" content="{{ __("meta.{$page['component']}.description") }}">
            <link rel="canonical" href="{{ $url }}">
            @foreach (['de', 'en'] as $lang)
                <link rel="alternate" hreflang="{{ $lang }}" href="{{ $url }}?lang={{ $lang }}">
            @endforeach
            <link rel="alternate" hreflang="x-default" href="{{ $url }}">
            <meta property="og:type" content="website">
            <meta property="og:site_name" content="ContractLens">
            <meta property="og:title" content="{{ __("meta.{$page['component']}.title") }}">
            <meta property="og:description" content="{{ __("meta.{$page['component']}.description") }}">
            <meta property="og:url" content="{{ $url }}">
            <meta property="og:locale" content="{{ app()->getLocale() === 'de' ? 'de_DE' : 'en_GB' }}">
            <meta property="og:image" content="{{ rtrim(config('app.url'), '/') }}/images/og.png">
            <meta property="og:image:width" content="1200">
            <meta property="og:image:height" content="630">
            <meta property="og:image:alt" content="{{ __('meta.image_alt') }}">
            <meta name="twitter:card" content="summary_large_image">
        @else
            <meta name="robots" content="noindex">
        @endif
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
