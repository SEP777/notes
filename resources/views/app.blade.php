<!DOCTYPE html>
@php(['id' => $theme, 'lightOnly' => $lightOnly, 'css' => $themeCss] = \App\Support\Themes::current(auth()->user()))
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $theme }}" data-light-only="{{ $lightOnly ? '1' : '0' }}" @class(['dark' => ! $lightOnly && ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#fffbeb" media="(prefers-color-scheme: light)">
        <meta name="theme-color" content="#09090b" media="(prefers-color-scheme: dark)">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="Notes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script nonce="{{ Vite::cspNonce() }}">
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                // Themes like Windows XP only exist in light.
                if (appearance === 'system' && {{ $lightOnly ? 'false' : 'true' }}) {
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

        {{-- Own theme of the account: only checked colour values (App\Support\Themes::css). --}}
        <style id="user-themes">{!! $themeCss !!}</style>

        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <link rel="manifest" href="/manifest.webmanifest">

        {{-- Addon pages are named "<id>::<Page>" (resources/js/lib/addons.ts). --}}
        @php([$addonId, $addonPage] = str_contains($page['component'], '::') ? explode('::', $page['component'], 2) : [null, null])
        @vite(['resources/css/app.css', 'resources/js/app.ts', $addonId !== null ? "addons/{$addonId}/resources/js/pages/{$addonPage}.vue" : "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
