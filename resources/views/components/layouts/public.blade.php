@props(['title' => null, 'description' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title !== null ? $title.' · ' : '' }}{{ config('app.name') }}</title>
        <meta name="description" content="{{ $description ?? 'RecycleMate membantu kamu memilah, mencatat, dan menyetorkan sampah daur ulang ke mitra terdekat.' }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-white font-sans text-ink-800">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-brand-600 focus:px-4 focus:py-2 focus:text-white">
            Lewati ke konten utama
        </a>

        @include('partials.public-header')

        <main id="main-content">
            {{ $slot }}
        </main>

        @include('partials.public-footer')

        @stack('scripts')
    </body>
</html>
