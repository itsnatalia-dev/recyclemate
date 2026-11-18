<x-app-layout>
    <x-slot name="title">Dashboard Mitra</x-slot>

    <x-ui.page-header
        title="Dashboard Mitra"
        description="Pantau setoran masuk dan jadwal operasional lokasimu."
    >
        <x-slot name="actions">
            <x-ui.button href="{{ route('partner.recap.index') }}" variant="secondary">
                <x-ui.icon name="chart" class="h-4 w-4" />
                Rekap sampah
            </x-ui.button>
            <x-ui.button href="{{ route('partner.deposits.index') }}">
                <x-ui.icon name="truck" class="h-4 w-4" />
                Setoran masuk
            </x-ui.button>
        </x-slot>
    </x-ui.page-header>

    @if ($partner === null)
        <x-ui.empty-state
            title="Akun mitra belum terhubung"
            description="Akunmu memiliki peran mitra, tetapi belum terhubung ke lokasi bank sampah. Hubungi admin untuk melengkapi data lokasi."
        />
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <x-ui.stat label="Setoran menunggu" :value="number_format($openCount, 0, ',', '.')" hint="Diajukan, dikonfirmasi, atau dalam penjemputan" />
            <x-ui.stat label="Jadwal hari ini" :value="number_format($todayCount, 0, ',', '.')" hint="Setoran yang dijadwalkan hari ini" />
            <x-ui.stat label="Kategori diterima" :value="number_format($partner->wasteCategories->count(), 0, ',', '.')" hint="Jenis sampah yang bisa diverifikasi" />
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-5">
            <x-ui.card class="lg:col-span-3" title="{{ $partner->location_name }}" description="{{ $partner->address }}">
                <div class="flex flex-wrap gap-2">
                    @forelse ($partner->wasteCategories as $category)
                        <x-ui.category-chip :category="$category" />
                    @empty
                        <p class="text-sm text-ink-500">Belum ada kategori sampah yang diterima.</p>
                    @endforelse
                </div>

                @if ($partner->operating_hours)
                    <dl class="mt-5 grid gap-2 text-sm sm:grid-cols-2">
                        @foreach ($partner->operating_hours as $day => $hours)
                            <div class="flex justify-between gap-3 rounded-lg bg-ink-50 px-3 py-2">
                                <dt class="font-medium capitalize text-ink-600">{{ $day }}</dt>
                                <dd class="text-ink-500">{{ $hours }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </x-ui.card>

            <x-ui.card class="lg:col-span-2" title="Setoran terbaru" description="Lima pengajuan terakhir." :padding="false">
                @if ($recentDeposits->isEmpty())
                    <div class="p-5">
                        <x-ui.empty-state title="Belum ada setoran masuk" description="Setoran dari warga akan muncul di sini setelah diajukan." />
                    </div>
                @else
                    <ul class="divide-y divide-ink-200">
                        @foreach ($recentDeposits as $deposit)
                            <li>
                                <a href="{{ route('partner.deposits.show', $deposit) }}" class="flex items-center justify-between gap-3 px-5 py-3 transition hover:bg-ink-50/70">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-ink-900">{{ $deposit->user->name }}</p>
                                        <p class="text-xs text-ink-500">{{ $deposit->scheduled_at->translatedFormat('j M Y, H:i') }} · {{ $deposit->method->label() }}</p>
                                    </div>
                                    <x-ui.status-badge :status="$deposit->status" class="shrink-0" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>

        <x-ui.card class="mt-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-ink-900">Verifikasi setoran menunggu</h2>
                    <p class="mt-1 max-w-xl text-sm text-ink-500">
                        Timbang berat aktual per kategori, lalu verifikasi. Poin warga dihitung dan ditambahkan otomatis.
                    </p>
                </div>
                <x-ui.button href="{{ route('partner.deposits.index') }}" class="shrink-0">Buka setoran masuk</x-ui.button>
            </div>
        </x-ui.card>
    @endif
</x-app-layout>
