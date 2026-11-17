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
    <body
        x-data="{ sidebarOpen: false }"
        x-on:keydown.escape.window="sidebarOpen = false"
        :class="sidebarOpen ? 'overflow-hidden lg:overflow-auto' : ''"
        class="min-h-screen bg-ink-50 font-sans"
    >
        <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-brand-600 focus:px-4 focus:py-2 focus:text-white">
            Lewati ke konten utama
        </a>

        <div class="min-h-screen lg:flex">
            <div x-cloak x-show="sidebarOpen" class="fixed inset-0 z-30 bg-ink-900/50 lg:hidden" @click="sidebarOpen = false" aria-hidden="true"></div>

            <aside
                x-cloak
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
                class="fixed inset-y-0 left-0 z-40 flex w-72 flex-col border-r border-ink-200 bg-white transition-transform duration-200 lg:static lg:translate-x-0"
            >
                <div class="flex h-16 items-center gap-3 border-b border-ink-200 px-5">
                    <a href="{{ route('home') }}" class="flex items-center gap-2.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-600 text-white">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 19h10a2 2 0 0 0 1.7-3l-2.4-4M9 5.5 6.6 9.6a2 2 0 0 0 0 2l1 1.7M12 4l2 3.4M8.5 14.5 7 19m9-9 2 3.4M9.5 19H17" />
                            </svg>
                        </span>
                        <span class="text-lg font-bold tracking-tight text-ink-900">RecycleMate</span>
                    </a>
                    <button type="button" class="ml-auto rounded-lg p-2 text-ink-500 hover:bg-ink-100 lg:hidden" @click="sidebarOpen = false" aria-label="Tutup menu">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5" aria-label="Navigasi utama" @click="sidebarOpen = false">
                    @include('partials.sidebar-links')
                </nav>

                <div class="border-t border-ink-200 p-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-100 text-sm font-semibold text-brand-700">
                            {{ Str::of(Auth::user()->name)->substr(0, 1)->upper() }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-ink-900">{{ Auth::user()->name }}</p>
                            <p class="truncate text-xs text-ink-500">{{ Auth::user()->role->label() }}</p>
                        </div>
                    </div>
                </div>
            </aside>

            <div class="flex min-h-screen flex-1 flex-col">
                <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-ink-200 bg-white/90 px-4 backdrop-blur sm:px-6 lg:px-8">
                    <button type="button" class="rounded-lg p-2 text-ink-500 hover:bg-ink-100 lg:hidden" @click="sidebarOpen = true" aria-label="Buka menu">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
                    </button>

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-ink-900">{{ $title ?? 'Dashboard' }}</p>
                        <p class="hidden text-xs text-ink-400 sm:block">{{ now()->translatedFormat('l, j F Y') }}</p>
                    </div>

                    @php
                        $headerNotifications = Auth::user()->notifications()->latest()->limit(5)->get();
                        $headerUnreadCount = Auth::user()->unreadNotifications()->count();
                    @endphp

                    <div x-data="{ open: false }" class="relative">
                        <button
                            type="button"
                            @click="open = !open"
                            class="relative rounded-lg p-2 text-ink-500 hover:bg-ink-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                            :aria-expanded="open"
                            aria-label="Notifikasi"
                        >
                            <x-ui.icon name="bell" class="h-5 w-5" />
                            @if ($headerUnreadCount > 0)
                                <span class="absolute right-0 top-0 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white">
                                    {{ $headerUnreadCount > 9 ? '9+' : $headerUnreadCount }}
                                </span>
                            @endif
                        </button>

                        <div
                            x-cloak
                            x-show="open"
                            @click.outside="open = false"
                            class="fixed inset-x-4 top-16 z-30 overflow-hidden rounded-xl border border-ink-200 bg-white shadow-lg sm:absolute sm:inset-x-auto sm:right-0 sm:top-auto sm:mt-2 sm:w-80"
                        >
                            <div class="flex items-center justify-between border-b border-ink-100 px-4 py-2.5">
                                <p class="text-sm font-semibold text-ink-900">Notifikasi</p>
                                @if ($headerUnreadCount > 0)
                                    <form method="POST" action="{{ route('notifications.read-all') }}">
                                        @csrf
                                        <button type="submit" class="text-xs font-semibold text-brand-700 hover:underline">Tandai semua</button>
                                    </form>
                                @endif
                            </div>

                            <div class="max-h-96 overflow-y-auto">
                                @forelse ($headerNotifications as $notification)
                                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="flex w-full items-start gap-2.5 px-4 py-3 text-left transition hover:bg-ink-50 {{ $notification->read_at === null ? 'bg-brand-50/40' : '' }}"
                                        >
                                            <span class="mt-0.5 h-2 w-2 shrink-0 rounded-full {{ $notification->read_at === null ? 'bg-brand-500' : 'bg-ink-200' }}"></span>
                                            <span class="min-w-0">
                                                <span class="block truncate text-sm font-semibold text-ink-900">{{ $notification->data['title'] ?? 'Notifikasi' }}</span>
                                                <span class="mt-0.5 block text-xs text-ink-500">{{ Str::limit($notification->data['message'] ?? '', 70) }}</span>
                                                <span class="mt-0.5 block text-[11px] text-ink-400">{{ $notification->created_at?->diffForHumans() }}</span>
                                            </span>
                                        </button>
                                    </form>
                                @empty
                                    <p class="px-4 py-6 text-center text-sm text-ink-500">Belum ada notifikasi.</p>
                                @endforelse
                            </div>

                            <a href="{{ route('notifications.index') }}" class="block border-t border-ink-100 px-4 py-2.5 text-center text-sm font-semibold text-brand-700 hover:bg-ink-50">
                                Lihat semua notifikasi
                            </a>
                        </div>
                    </div>

                    <div x-data="{ open: false }" class="relative">
                        <button type="button" @click="open = !open" class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm font-medium text-ink-600 hover:bg-ink-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500" :aria-expanded="open" aria-haspopup="true">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-ink-200 text-xs font-semibold text-ink-700">
                                {{ Str::of(Auth::user()->name)->substr(0, 1)->upper() }}
                            </span>
                            <span class="hidden sm:inline">{{ Str::of(Auth::user()->name)->explode(' ')->first() }}</span>
                            <svg class="h-4 w-4 text-ink-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" /></svg>
                        </button>

                        <div x-cloak x-show="open" @click.outside="open = false" class="absolute right-0 mt-2 w-56 overflow-hidden rounded-xl border border-ink-200 bg-white py-1 shadow-lg">
                            <div class="border-b border-ink-100 px-4 py-2">
                                <p class="truncate text-sm font-semibold text-ink-900">{{ Auth::user()->name }}</p>
                                <p class="truncate text-xs text-ink-500">{{ Auth::user()->email }}</p>
                            </div>
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm text-ink-700 hover:bg-ink-50">Profil & Keamanan</a>
                            @if (Auth::user()->isPartner())
                                <a href="{{ route('partner.dashboard') }}" class="block px-4 py-2 text-sm text-ink-700 hover:bg-ink-50">Panel Mitra</a>
                            @endif
                            @if (Auth::user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 text-sm text-ink-700 hover:bg-ink-50">Panel Admin</a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="block w-full px-4 py-2 text-left text-sm text-rose-600 hover:bg-rose-50">Keluar</button>
                            </form>
                        </div>
                    </div>
                </header>

                <main id="main-content" class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                    <div class="mx-auto max-w-7xl">
                        @if (session('status'))
                            <x-ui.alert type="success" class="mb-5">{{ session('status') }}</x-ui.alert>
                        @endif

                        @if (session('error'))
                            <x-ui.alert type="danger" class="mb-5">{{ session('error') }}</x-ui.alert>
                        @endif

                        @if ($errors->any())
                            <x-ui.alert type="danger" class="mb-5">
                                <div>
                                    <p class="font-semibold">Ada data yang perlu diperbaiki.</p>
                                    <ul class="mt-1 list-inside list-disc">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            </x-ui.alert>
                        @endif

                        {{ $slot }}
                    </div>
                </main>
            </div>
        </div>

        @stack('scripts')
    </body>
</html>
