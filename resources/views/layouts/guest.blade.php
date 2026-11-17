<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-ink-50 font-sans">
        <div class="grid min-h-screen lg:grid-cols-2">
            <aside class="relative hidden overflow-hidden bg-brand-800 p-10 text-white lg:flex lg:flex-col lg:justify-between">
                <div class="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full bg-brand-600/40 blur-2xl" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -bottom-32 -left-16 h-96 w-96 rounded-full bg-brand-900/60 blur-2xl" aria-hidden="true"></div>

                <a href="{{ route('home') }}" class="relative flex items-center gap-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-brand-800">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15">
                        <x-ui.icon name="recycle" class="h-6 w-6" />
                    </span>
                    <span class="text-lg font-bold tracking-tight">RecycleMate</span>
                </a>

                <div class="relative max-w-md">
                    <h1 class="text-3xl font-bold leading-tight">Ubah sampah menjadi manfaat yang bisa kamu lihat.</h1>
                    <p class="mt-4 text-sm leading-relaxed text-brand-100">
                        Catat sampahmu, ajukan setoran ke mitra bank sampah terdekat, dan kumpulkan poin dari setiap kilogram yang berhasil didaur ulang.
                    </p>

                    <ul class="mt-8 space-y-3 text-sm text-brand-50">
                        <li class="flex items-start gap-3">
                            <x-ui.icon name="check" class="mt-0.5 h-5 w-5 shrink-0 text-brand-300" />
                            Panduan memilah yang jelas dan mudah diikuti.
                        </li>
                        <li class="flex items-start gap-3">
                            <x-ui.icon name="check" class="mt-0.5 h-5 w-5 shrink-0 text-brand-300" />
                            Setoran diverifikasi mitra, poin masuk otomatis.
                        </li>
                        <li class="flex items-start gap-3">
                            <x-ui.icon name="check" class="mt-0.5 h-5 w-5 shrink-0 text-brand-300" />
                            Riwayat dan dampak lingkungan dalam satu tempat.
                        </li>
                    </ul>
                </div>

                <p class="relative text-xs text-brand-200">© {{ date('Y') }} RecycleMate. Bersama mengurangi sampah ke TPA.</p>
            </aside>

            <main class="flex flex-col justify-center px-6 py-12 sm:px-10">
                <div class="mx-auto w-full max-w-md">
                    <a href="{{ route('home') }}" class="mb-8 flex items-center gap-2 lg:hidden">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-600 text-white">
                            <x-ui.icon name="recycle" class="h-5 w-5" />
                        </span>
                        <span class="text-lg font-bold tracking-tight text-ink-900">RecycleMate</span>
                    </a>

                    {{ $slot }}
                </div>
            </main>
        </div>
    </body>
</html>
