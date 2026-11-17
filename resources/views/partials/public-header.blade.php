@php
    $navLink = 'rounded-lg px-3 py-2 text-sm font-medium text-ink-600 transition hover:bg-ink-100 hover:text-brand-700';
    $navLinkActive = 'rounded-lg bg-brand-50 px-3 py-2 text-sm font-semibold text-brand-700';
@endphp

<header x-data="{ open: false }" class="sticky top-0 z-30 border-b border-ink-200/80 bg-white/90 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-600 text-white">
                <x-ui.icon name="recycle" class="h-5 w-5" />
            </span>
            <span class="text-lg font-bold tracking-tight text-ink-900">RecycleMate</span>
        </a>

        <nav class="hidden items-center gap-1 lg:flex" aria-label="Navigasi utama">
            <a href="{{ route('home') }}#cara-kerja" class="{{ $navLink }}">Cara kerja</a>
            <a href="{{ route('guide.index') }}" class="{{ request()->routeIs('guide.*') ? $navLinkActive : $navLink }}">Panduan pemilahan</a>
            <a href="{{ route('partners.index') }}" class="{{ request()->routeIs('partners.*') ? $navLinkActive : $navLink }}">Mitra bank sampah</a>
        </nav>

        <div class="hidden items-center gap-2 lg:flex">
            @auth
                <x-ui.button href="{{ route(auth()->user()->homeRouteName()) }}" size="sm">Buka dashboard</x-ui.button>
            @else
                <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-ink-600 transition hover:bg-ink-100">Masuk</a>
                <x-ui.button href="{{ route('register') }}" size="sm">Daftar gratis</x-ui.button>
            @endauth
        </div>

        <button
            type="button"
            class="rounded-lg p-2 text-ink-600 transition hover:bg-ink-100 lg:hidden"
            @click="open = !open"
            :aria-expanded="open"
            :aria-label="open ? 'Tutup menu' : 'Buka menu'"
            aria-controls="public-mobile-menu"
        >
            <svg x-show="!open" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
            <svg x-cloak x-show="open" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" d="M6 18 18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <div x-cloak x-show="open" id="public-mobile-menu" class="max-h-[calc(100vh-4rem)] overflow-y-auto border-t border-ink-200 bg-white px-4 pb-4 pt-2 lg:hidden">
        <nav class="space-y-1" aria-label="Navigasi seluler">
            <a href="{{ route('home') }}#cara-kerja" class="block rounded-lg px-3 py-2.5 text-sm font-medium text-ink-600 hover:bg-ink-100">Cara kerja</a>
            <a href="{{ route('guide.index') }}" class="block rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs('guide.*') ? 'bg-brand-50 text-brand-700' : 'text-ink-600 hover:bg-ink-100' }}">Panduan pemilahan</a>
            <a href="{{ route('partners.index') }}" class="block rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs('partners.*') ? 'bg-brand-50 text-brand-700' : 'text-ink-600 hover:bg-ink-100' }}">Mitra bank sampah</a>
        </nav>

        <div class="mt-3 flex flex-col gap-2 border-t border-ink-100 pt-3">
            @auth
                <x-ui.button href="{{ route(auth()->user()->homeRouteName()) }}" size="sm" class="w-full">Buka dashboard</x-ui.button>
            @else
                <x-ui.button href="{{ route('register') }}" size="sm" class="w-full">Daftar gratis</x-ui.button>
                <a href="{{ route('login') }}" class="rounded-lg px-3 py-2.5 text-center text-sm font-semibold text-ink-600 hover:bg-ink-100">Masuk</a>
            @endauth
        </div>
    </div>
</header>
