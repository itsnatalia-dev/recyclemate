@php
    $user = Auth::user();
    $active = 'sidebar-link sidebar-link-active';
    $idle = 'sidebar-link';
    $soon = 'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-ink-400';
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
        <a href="{{ route('deposits.create') }}" class="{{ request()->routeIs('deposits.create') ? $active : $idle }}">
            <x-ui.icon name="plus" />
            Ajukan Setoran
        </a>
        <a href="{{ route('deposits.index') }}" class="{{ request()->routeIs('deposits.index') || request()->routeIs('deposits.show') ? $active : $idle }}">
            <x-ui.icon name="history" />
            Riwayat Setoran
        </a>
        <a href="{{ route('history.index') }}" class="{{ request()->routeIs('history.*') ? $active : $idle }}">
            <x-ui.icon name="chart" />
            Riwayat & Dampak
        </a>
        <a href="{{ route('rewards.index') }}" class="{{ request()->routeIs('rewards.*') || request()->routeIs('redemptions.*') ? $active : $idle }}">
            <x-ui.icon name="gift" />
            Reward & Poin
        </a>
    </div>
@endif

@if ($user->isPartner())
    <div class="space-y-1">
        <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-ink-400">Mitra</p>
        <a href="{{ route('partner.dashboard') }}" class="{{ request()->routeIs('partner.dashboard') ? $active : $idle }}">
            <x-ui.icon name="dashboard" />
            Dashboard Mitra
        </a>
        <a href="{{ route('partner.deposits.index') }}" class="{{ request()->routeIs('partner.deposits.*') ? $active : $idle }}">
            <x-ui.icon name="truck" />
            Setoran & Verifikasi
        </a>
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
        <a href="{{ route('admin.categories.index') }}" class="{{ request()->routeIs('admin.categories.*') ? $active : $idle }}">
            <x-ui.icon name="tag" />
            Kategori & Poin
        </a>
        <a href="{{ route('admin.partners.index') }}" class="{{ request()->routeIs('admin.partners.*') ? $active : $idle }}">
            <x-ui.icon name="store" />
            Kelola Mitra
        </a>
        <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? $active : $idle }}">
            <x-ui.icon name="users" />
            Pengguna
        </a>
        <a href="{{ route('admin.rewards.index') }}" class="{{ request()->routeIs('admin.rewards.*') ? $active : $idle }}">
            <x-ui.icon name="gift" />
            Kelola Reward
        </a>
        <a href="{{ route('admin.redemptions.index') }}" class="{{ request()->routeIs('admin.redemptions.*') ? $active : $idle }}">
            <x-ui.icon name="check" />
            Penukaran Reward
        </a>
        <a href="{{ route('admin.activity.index') }}" class="{{ request()->routeIs('admin.activity.*') ? $active : $idle }}">
            <x-ui.icon name="activity" />
            Log Aktivitas
        </a>
    </div>
@endif

<div class="space-y-1">
    <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-ink-400">Akun</p>
    <a href="{{ route('notifications.index') }}" class="{{ request()->routeIs('notifications.*') ? $active : $idle }}">
        <x-ui.icon name="bell" />
        Notifikasi
    </a>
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
