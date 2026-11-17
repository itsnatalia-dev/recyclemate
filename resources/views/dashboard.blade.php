<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>

    <x-ui.page-header
        title="Halo, {{ Str::of($user->name)->explode(' ')->first() }}"
        description="Ini ringkasan kontribusi daur ulangmu di RecycleMate."
    >
        <x-slot name="actions">
            <x-ui.button href="{{ route('waste-items.create') }}">
                <x-ui.icon name="plus" class="h-4 w-4" />
                Catat sampah
            </x-ui.button>
            <x-ui.button href="{{ route('deposits.create') }}" variant="secondary">Ajukan setoran</x-ui.button>
            <x-ui.button href="{{ route('history.index') }}" variant="secondary">Riwayat & dampak</x-ui.button>
        </x-slot>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Saldo poin" :value="number_format($user->point_balance, 0, ',', '.')" hint="Poin dari setoran terverifikasi" />
        <x-ui.stat label="Sampah tercatat" :value="number_format($draftCount, 0, ',', '.')" hint="Catatan yang belum diajukan" />
        <x-ui.stat label="Total setoran" :value="number_format($depositCount, 0, ',', '.')" hint="Seluruh pengajuan setoran" />
        <x-ui.stat label="Berat tersetor" :value="number_format((float) $completedWeight, 2, ',', '.').' kg'" hint="Dari setoran terverifikasi" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-5">
        <x-ui.card class="lg:col-span-3" title="Setoran terbaru" description="Lima pengajuan setoran terakhir." :padding="false">
            <x-slot name="actions">
                <a href="{{ route('deposits.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">Lihat semua</a>
            </x-slot>

            @if ($recentDeposits->isEmpty())
                <div class="p-5">
                    <x-ui.empty-state
                        title="Belum ada setoran"
                        description="Mulai dari botol plastik atau kardus bekas di rumahmu. Catat sampahmu, lalu ajukan setoran ke mitra terdekat."
                    >
                        <x-slot name="action">
                            <x-ui.button href="{{ route('deposits.create') }}">Ajukan setoran</x-ui.button>
                        </x-slot>
                    </x-ui.empty-state>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead>
                            <tr>
                                <th>Jadwal</th>
                                <th>Mitra</th>
                                <th>Metode</th>
                                <th>Status</th>
                                <th class="text-right">Poin</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentDeposits as $deposit)
                                <tr>
                                    <td>{{ $deposit->scheduled_at->translatedFormat('j M Y, H:i') }}</td>
                                    <td>{{ $deposit->partner->location_name }}</td>
                                    <td>{{ $deposit->method->label() }}</td>
                                    <td><x-ui.status-badge :status="$deposit->status" /></td>
                                    <td class="text-right font-semibold">{{ number_format($deposit->total_points, 0, ',', '.') }}</td>
                                    <td class="text-right">
                                        <a href="{{ route('deposits.show', $deposit) }}" class="text-sm font-semibold text-brand-700 hover:underline">Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>

        <x-ui.card class="lg:col-span-2" title="Kategori dengan poin tertinggi" description="Nilai poin per kilogram.">
            <ul class="space-y-3">
                @foreach ($categories as $category)
                    <li class="flex items-center justify-between gap-3">
                        <x-ui.category-chip :category="$category" />
                        <span class="text-sm font-semibold text-ink-700">{{ number_format($category->points_per_kg, 0, ',', '.') }} poin/kg</span>
                    </li>
                @endforeach
            </ul>

            <a href="{{ route('guide.index') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:underline">
                Baca panduan pemilahan
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
                </svg>
            </a>
        </x-ui.card>
    </div>

    <div class="mt-6 overflow-hidden rounded-2xl bg-brand-800 px-6 py-6 text-white sm:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-semibold">Siap mulai memilah?</h2>
                <p class="mt-1 max-w-xl text-sm text-brand-100">
                    Catat sampah yang sudah kamu pilah, lengkapi estimasi beratnya, lalu ajukan setoran ke mitra bank sampah terdekat.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button href="{{ route('deposits.create') }}" variant="secondary" class="shrink-0">Ajukan setoran</x-ui.button>
                <x-ui.button href="{{ route('waste-items.index') }}" variant="secondary" class="shrink-0">Lihat sampah saya</x-ui.button>
            </div>
        </div>
    </div>
</x-app-layout>
