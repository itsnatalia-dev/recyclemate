<x-app-layout>
    <x-slot name="title">Setoran Saya</x-slot>

    <x-ui.page-header
        title="Setoran saya"
        description="Ajukan catatan sampah ke mitra, lalu pantau status verifikasi dan poinnya di sini."
    >
        <x-slot name="actions">
            <x-ui.button href="{{ route('deposits.create') }}">
                <x-ui.icon name="plus" class="h-4 w-4" />
                Ajukan setoran
            </x-ui.button>
        </x-slot>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-ui.stat
            label="Setoran aktif"
            :value="number_format($openCount, 0, ',', '.')"
            hint="Menunggu konfirmasi atau verifikasi"
        />
        <x-ui.stat
            label="Berat terverifikasi"
            :value="number_format((float) $completedWeight, 2, ',', '.').' kg'"
            hint="Dari setoran yang sudah diverifikasi"
        />
        <x-ui.stat
            label="Poin dari setoran"
            :value="number_format($earnedPoints, 0, ',', '.').' poin'"
            hint="Poin aktual setelah verifikasi mitra"
        />
    </div>

    @if ($draftCount > 0)
        <x-ui.alert type="info" class="mt-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p>
                    Kamu punya <span class="font-semibold">{{ number_format($draftCount, 0, ',', '.') }} draf catatan sampah</span>
                    yang siap diajukan ke mitra.
                </p>
                <x-ui.button href="{{ route('deposits.create') }}" variant="secondary" size="sm">Pilih dan ajukan</x-ui.button>
            </div>
        </x-ui.alert>
    @endif

    <x-ui.card class="mt-6" :padding="false">
        <div class="card-header">
            <div>
                <h2 class="text-base font-semibold text-ink-900">Riwayat setoran</h2>
                <p class="mt-0.5 text-sm text-ink-500">
                    {{ number_format($deposits->total(), 0, ',', '.') }} setoran tercatat.
                </p>
            </div>
            <a href="{{ route('waste-items.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">Catatan sampah</a>
        </div>

        @if ($deposits->isEmpty())
            <div class="p-5">
                <x-ui.empty-state
                    title="Belum ada setoran"
                    description="Catat sampah yang sudah dipilah, lalu ajukan setoran ke mitra bank sampah. Poin dihitung dari berat aktual saat mitra memverifikasi."
                >
                    <x-slot name="action">
                        <x-ui.button href="{{ route('deposits.create') }}">Ajukan setoran pertama</x-ui.button>
                    </x-slot>
                </x-ui.empty-state>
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
                            href="{{ route('deposits.show', $deposit) }}"
                            class="flex flex-col gap-4 px-5 py-4 transition hover:bg-ink-50/70 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="flex min-w-0 items-start gap-3">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                                    <x-ui.icon :name="$deposit->method === \App\Enums\DepositMethod::Pickup ? 'truck' : 'store'" class="h-5 w-5" />
                                </span>

                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-semibold text-ink-900">{{ $deposit->partner->location_name }}</p>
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
                                    <p class="text-xs text-ink-400">{{ $isSettled ? 'poin diterima' : 'estimasi poin' }}</p>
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
</x-app-layout>
