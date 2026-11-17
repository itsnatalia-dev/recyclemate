@php
    $user = Auth::user();
    $active = 'sidebar-link sidebar-link-active';
    $idle = 'sidebar-link';
    $soon = 'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-ink-400';
@endphp

@if ($user->isUser())
    <div class="space-y-1">
        <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-ink-400">Warga</p>
        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? $active : $idle }}">
            <x-ui.icon name="dashboard" />
            Dashboard
        </a>
        <a href="{{ route('waste-items.index') }}" class="{{ request()->routeIs('waste-items.*') ? $active : $idle }}">
            <x-ui.icon name="trash" />
            Sampah Saya
        </a>
        <span class="{{ $soon }}" aria-disabled="true">
            <x-ui.icon name="plus" />
            Ajukan Setoran
            <span class="ml-auto badge badge-neutral">Segera</span>
        </span>
        <span class="{{ $soon }}" aria-disabled="true">
            <x-ui.icon name="history" />
            Riwayat Setoran
            <span class="ml-auto badge badge-neutral">Segera</span>
        </span>
        <span class="{{ $soon }}" aria-disabled="true">
            <x-ui.icon name="gift" />
            Poin & Reward
            <span class="ml-auto badge badge-neutral">Segera</span>
        </span>
    </div>
@endif

@if ($user->isPartner())
    <div class="space-y-1">
        <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-ink-400">Mitra</p>
        <a href="{{ route('partner.dashboard') }}" class="{{ request()->routeIs('partner.dashboard') ? $active : $idle }}">
            <x-ui.icon name="dashboard" />
            Dashboard Mitra
        </a>
        <span class="{{ $soon }}" aria-disabled="true">
            <x-ui.icon name="truck" />
            Setoran Masuk
            <span class="ml-auto badge badge-neutral">Segera</span>
        </span>
        <span class="{{ $soon }}" aria-disabled="true">
            <x-ui.icon name="scale" />
            Verifikasi Setoran
            <span class="ml-auto badge badge-neutral">Segera</span>
        </span>
        <span class="{{ $soon }}" aria-disabled="true">
            <x-ui.icon name="chart" />
            Rekap Sampah
            <span class="ml-auto badge badge-neutral">Segera</span>
        </span>
    </div>
@endif

@if ($user->isAdmin())
    <div class="space-y-1">
        <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-ink-400">Admin</p>
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? $active : $idle }}">
            <x-ui.icon name="dashboard" />
            Dashboard Statistik
        </a>
        <span class="{{ $soon }}" aria-disabled="true">
            <x-ui.icon name="tag" />
            Kategori & Poin
            <span class="ml-auto badge badge-neutral">Segera</span>
        </span>
        <span class="{{ $soon }}" aria-disabled="true">
            <x-ui.icon name="users" />
            Mitra & Pengguna
            <span class="ml-auto badge badge-neutral">Segera</span>
        </span>
        <span class="{{ $soon }}" aria-disabled="true">
            <x-ui.icon name="gift" />
            Kelola Reward
            <span class="ml-auto badge badge-neutral">Segera</span>
        </span>
        <span class="{{ $soon }}" aria-disabled="true">
            <x-ui.icon name="activity" />
            Log Aktivitas
            <span class="ml-auto badge badge-neutral">Segera</span>
        </span>
    </div>
@endif

<div class="space-y-1">
    <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-ink-400">Akun</p>
    <a href="{{ route('profile.edit') }}" class="{{ request()->routeIs('profile.*') ? $active : $idle }}">
        <x-ui.icon name="user" />
        Profil & Keamanan
    </a>
    <a href="{{ route('guide.index') }}" class="{{ request()->routeIs('guide.*') ? $active : $idle }}">
        <x-ui.icon name="book" />
        Panduan Pemilahan
    </a>
    <a href="{{ route('partners.index') }}" class="{{ request()->routeIs('partners.*') ? $active : $idle }}">
        <x-ui.icon name="store" />
        Mitra Bank Sampah
    </a>
</div>
