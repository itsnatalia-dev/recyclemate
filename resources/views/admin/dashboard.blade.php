<x-app-layout>
    <x-slot name="title">Dashboard Admin</x-slot>

    <x-ui.page-header
        title="Dashboard Admin"
        description="Ringkasan pengguna, mitra, dan volume sampah platform."
    />

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-ui.stat label="Warga terdaftar" :value="number_format($residentCount, 0, ',', '.')" />
        <x-ui.stat label="Mitra aktif" :value="number_format($partnerCount, 0, ',', '.')" />
        <x-ui.stat label="Kategori aktif" :value="number_format($categoryCount, 0, ',', '.')" />
        <x-ui.stat label="Total setoran" :value="number_format($depositCount, 0, ',', '.')" />
        <x-ui.stat label="Berat tersetor" :value="number_format((float) $totalWeight, 2, ',', '.').' kg'" hint="Dari setoran terverifikasi" />
        <x-ui.stat label="Poin diberikan" :value="number_format((int) $totalPoints, 0, ',', '.')" hint="Akumulasi poin setoran" />
        <x-ui.stat label="Penukaran menunggu" :value="number_format($pendingRedemptions, 0, ',', '.')" hint="Perlu diproses admin" />
    </div>

    @if ($pendingRedemptions > 0)
        <x-ui.alert type="warning" class="mt-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p>
                    Ada <span class="font-semibold">{{ number_format($pendingRedemptions, 0, ',', '.') }} penukaran reward</span>
                    yang menunggu diproses.
                </p>
                <x-ui.button href="{{ route('admin.redemptions.index') }}" variant="secondary" size="sm">Proses penukaran</x-ui.button>
            </div>
        </x-ui.alert>
    @endif

    <x-ui.card class="mt-6" title="Setoran terbaru" description="Lima pengajuan setoran terakhir di platform." :padding="false">
        @if ($recentDeposits->isEmpty())
            <div class="p-5">
                <x-ui.empty-state title="Belum ada setoran" description="Setoran warga akan tampil di sini setelah diajukan." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Warga</th>
                            <th>Mitra</th>
                            <th>Jadwal</th>
                            <th>Status</th>
                            <th class="text-right">Poin</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentDeposits as $deposit)
                            <tr>
                                <td class="font-medium text-ink-900">{{ $deposit->user->name }}</td>
                                <td>{{ $deposit->partner->location_name }}</td>
                                <td>{{ $deposit->scheduled_at->translatedFormat('j M Y, H:i') }}</td>
                                <td><x-ui.status-badge :status="$deposit->status" /></td>
                                <td class="text-right font-semibold">{{ number_format($deposit->total_points, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <a href="{{ route('admin.categories.index') }}" class="card card-body transition hover:border-brand-300 hover:shadow-md">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                <x-ui.icon name="tag" />
            </span>
            <p class="mt-3 text-sm font-semibold text-ink-900">Kategori & poin</p>
            <p class="mt-1 text-xs text-ink-500">Atur katalog kategori dan tarif poin per kilogram.</p>
        </a>

        <a href="{{ route('admin.partners.index') }}" class="card card-body transition hover:border-brand-300 hover:shadow-md">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                <x-ui.icon name="store" />
            </span>
            <p class="mt-3 text-sm font-semibold text-ink-900">Mitra bank sampah</p>
            <p class="mt-1 text-xs text-ink-500">Kelola lokasi mitra dan kategori yang diterima.</p>
        </a>

        <a href="{{ route('admin.users.index') }}" class="card card-body transition hover:border-brand-300 hover:shadow-md">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                <x-ui.icon name="users" />
            </span>
            <p class="mt-3 text-sm font-semibold text-ink-900">Pengguna</p>
            <p class="mt-1 text-xs text-ink-500">Buat akun dan atur peran warga, mitra, atau admin.</p>
        </a>

        <a href="{{ route('admin.rewards.index') }}" class="card card-body transition hover:border-brand-300 hover:shadow-md">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                <x-ui.icon name="gift" />
            </span>
            <p class="mt-3 text-sm font-semibold text-ink-900">Kelola reward</p>
            <p class="mt-1 text-xs text-ink-500">Atur hadiah, biaya poin, dan stok penukaran.</p>
        </a>
    </div>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-ink-200 bg-white px-5 py-4">
        <div>
            <p class="text-sm font-semibold text-ink-900">Butuh menelusuri aktivitas?</p>
            <p class="mt-0.5 text-xs text-ink-500">Log audit mencatat aksi warga, mitra, dan admin secara otomatis.</p>
        </div>
        <a href="{{ route('admin.activity.index') }}" class="btn btn-secondary btn-sm">Buka log aktivitas</a>
    </div>
</x-app-layout>
