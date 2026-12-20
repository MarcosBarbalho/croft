@props([
    'title' => null,
    'description' => null,
    'noindex' => false,
])

@php
    $siteName = config('app.name');
    $fullTitle = $title ? "{$title} — {$siteName}" : $siteName;
    $description ??= __('site.meta.default_description');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <script>document.documentElement.classList.add('js')</script>

        <title>{{ $fullTitle }}</title>
        <meta name="description" content="{{ $description }}">
        <link rel="canonical" href="{{ url()->current() }}">
        @if ($noindex)
            <meta name="robots" content="noindex, nofollow">
        @endif

        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ $siteName }}">
        <meta property="og:title" content="{{ $fullTitle }}">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:locale" content="{{ app()->getLocale() }}">

        {{ $head ?? '' }}

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <a class="skip-link" href="#main">{{ __('site.skip_to_content') }}</a>

        <div class="site">
            <x-site-header />

            <main id="main" class="site-main" tabindex="-1">
                {{ $slot }}
            </main>

            <x-site-footer />
        </div>
    </body>
</html>
