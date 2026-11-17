<x-app-layout>
    <x-slot name="title">Setoran Masuk</x-slot>

    <x-ui.page-header
        title="Setoran masuk"
        description="Konfirmasi jadwal, timbang berat aktual, lalu berikan poin ke warga."
    >
        <x-slot name="actions">
            <a href="{{ route('partner.dashboard') }}" class="btn btn-secondary">Dashboard mitra</a>
        </x-slot>
    </x-ui.page-header>

    @if ($partner === null)
        <x-ui.empty-state
            title="Akun mitra belum terhubung"
            description="Akunmu memiliki peran mitra, tetapi belum terhubung ke lokasi bank sampah. Hubungi admin untuk melengkapi data lokasi."
        />
    @else
        <div class="grid gap-4 sm:grid-cols-3">
            <x-ui.stat label="Perlu diproses" :value="number_format($statusCounts['open'], 0, ',', '.')" hint="Diajukan, dikonfirmasi, atau dijemput" />
            <x-ui.stat label="Selesai" :value="number_format($statusCounts['completed'], 0, ',', '.')" hint="Terverifikasi dan selesai" />
            <x-ui.stat label="Ditolak / batal" :value="number_format($statusCounts['rejected'], 0, ',', '.')" hint="Tidak jadi diproses" />
        </div>

        <nav class="mt-6 flex flex-wrap gap-2" aria-label="Filter status setoran">
            @foreach ($filters as $key => $label)
                <a
                    href="{{ route('partner.deposits.index', ['status' => $key]) }}"
                    class="inline-flex items-center gap-2 rounded-full px-3.5 py-2 text-sm font-medium transition {{ $activeFilter === $key ? 'bg-brand-600 text-white shadow-sm' : 'bg-white text-ink-600 ring-1 ring-ink-200 hover:bg-ink-50' }}"
                    @if ($activeFilter === $key) aria-current="page" @endif
                >
                    {{ $label }}
                    <span class="rounded-full px-1.5 text-xs {{ $activeFilter === $key ? 'bg-white/20' : 'bg-ink-100 text-ink-500' }}">
                        {{ number_format($statusCounts[$key] ?? 0, 0, ',', '.') }}
                    </span>
                </a>
            @endforeach
        </nav>

        <x-ui.card class="mt-6" :padding="false">
            <div class="card-header">
                <div>
                    <h2 class="text-base font-semibold text-ink-900">{{ $filters[$activeFilter] }}</h2>
                    <p class="mt-0.5 text-sm text-ink-500">
                        {{ number_format($deposits->total(), 0, ',', '.') }} setoran pada filter ini.
                    </p>
                </div>
                <a href="{{ route('partner.dashboard') }}" class="text-sm font-semibold text-brand-700 hover:underline">Kembali ke dashboard</a>
            </div>

            @if ($deposits->isEmpty())
                <div class="p-5">
                    <x-ui.empty-state
                        title="Tidak ada setoran di filter ini"
                        description="Setoran baru dari warga akan muncul di sini. Coba pilih filter lain bila ingin melihat riwayat."
                    />
                </div>
            @else
                <ul class="divide-y divide-ink-200">
                    @foreach ($deposits as $deposit)
                        @php
                            $isSettled = in_array($deposit->status, [\App\Enums\DepositStatus::Verified, \App\Enums\DepositStatus::Completed], true);
                            $weight = $isSettled ? $deposit->total_actual_weight : $deposit->total_estimated_weight;
                        @endphp

                        <li>
                            <a
                                href="{{ route('partner.deposits.show', $deposit) }}"
                                class="flex flex-col gap-4 px-5 py-4 transition hover:bg-ink-50/70 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div class="flex min-w-0 items-start gap-3">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                                        <x-ui.icon :name="$deposit->method === \App\Enums\DepositMethod::Pickup ? 'truck' : 'store'" class="h-5 w-5" />
                                    </span>

                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-semibold text-ink-900">{{ $deposit->user->name }}</p>
                                            <x-ui.status-badge :status="$deposit->status" />
                                        </div>
                                        <p class="mt-1 text-xs text-ink-500">
                                            {{ $deposit->method->label() }} · {{ $deposit->scheduled_at->translatedFormat('j M Y, H:i') }}
                                            · {{ number_format($deposit->items->count(), 0, ',', '.') }} kategori
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between gap-4 sm:justify-end">
                                    <div class="text-left sm:text-right">
                                        <p class="text-sm font-semibold text-ink-900">{{ number_format((float) $weight, 2, ',', '.') }} kg</p>
                                        <p class="text-xs text-ink-400">{{ $isSettled ? 'berat aktual' : 'estimasi berat' }}</p>
                                    </div>
                                    <div class="text-left sm:min-w-24 sm:text-right">
                                        <p class="text-sm font-semibold text-brand-700">{{ number_format($deposit->total_points, 0, ',', '.') }} poin</p>
                                        <p class="text-xs text-ink-400">{{ $isSettled ? 'poin diberikan' : 'setelah verifikasi' }}</p>
                                    </div>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if ($deposits->hasPages())
                    <div class="border-t border-ink-200 px-5 py-4">
                        {{ $deposits->links() }}
                    </div>
                @endif
            @endif
        </x-ui.card>
    @endif
</x-app-layout>
