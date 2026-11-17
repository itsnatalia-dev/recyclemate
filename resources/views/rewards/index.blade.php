<x-app-layout>
    <x-slot name="title">Reward & Poin</x-slot>

    <x-ui.page-header
        title="Tukar poin dengan reward"
        description="Poin dari setoran terverifikasi bisa kamu tukar dengan hadiah di bawah ini."
    >
        <x-slot name="actions">
            <x-ui.button href="{{ route('redemptions.index') }}" variant="secondary">Riwayat penukaran</x-ui.button>
            <x-ui.button href="{{ route('history.index') }}" variant="secondary">Riwayat & dampak</x-ui.button>
        </x-slot>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-ui.stat label="Saldo poin" :value="number_format($balance, 0, ',', '.').' poin'" hint="Siap ditukar dengan reward" />
        <x-ui.stat label="Reward tersedia" :value="number_format($rewards->count(), 0, ',', '.')" hint="Reward aktif di katalog" />
        <x-ui.stat
            label="Poin termurah"
            :value="$rewards->isNotEmpty() ? number_format($rewards->min('points_cost'), 0, ',', '.').' poin' : '—'"
            hint="Biaya reward paling terjangkau"
        />
    </div>

    @if ($rewards->isEmpty())
        <div class="mt-6">
            <x-ui.empty-state
                title="Belum ada reward"
                description="Admin belum menambahkan reward aktif. Kumpulkan poinmu dulu dari setoran sampah."
            >
                <x-slot name="action">
                    <x-ui.button href="{{ route('deposits.create') }}">Ajukan setoran</x-ui.button>
                </x-slot>
            </x-ui.empty-state>
        </div>
    @else
        <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($rewards as $reward)
                @php
                    $isOutOfStock = $reward->stock < 1;
                    $canAfford = $balance >= $reward->points_cost;
                @endphp

                <div class="card flex flex-col p-5">
                    <div class="flex items-start justify-between gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                            <x-ui.icon name="gift" class="h-5 w-5" />
                        </span>
                        @if ($isOutOfStock)
                            <x-ui.badge variant="warning">Stok habis</x-ui.badge>
                        @else
                            <x-ui.badge variant="success">Stok {{ number_format($reward->stock, 0, ',', '.') }}</x-ui.badge>
                        @endif
                    </div>

                    <h2 class="mt-3 text-base font-semibold text-ink-900">{{ $reward->name }}</h2>
                    <p class="mt-1 flex-1 text-sm text-ink-500">
                        {{ $reward->description ?? 'Reward dari RecycleMate.' }}
                    </p>

                    <p class="mt-4 text-xl font-extrabold tracking-tight text-brand-700">
                        {{ number_format($reward->points_cost, 0, ',', '.') }} poin
                    </p>

                    <div class="mt-3">
                        @if ($isOutOfStock)
                            <button type="button" class="btn btn-secondary w-full" disabled>Stok habis</button>
                        @elseif (! $canAfford)
                            <button type="button" class="btn btn-secondary w-full" disabled>Poin belum cukup</button>
                        @else
                            <form
                                method="POST"
                                action="{{ route('redemptions.store', $reward) }}"
                                onsubmit="return confirm('Tukar {{ $reward->points_cost }} poin dengan {{ $reward->name }}?');"
                            >
                                @csrf
                                <button type="submit" class="btn btn-primary w-full">Tukar sekarang</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <x-ui.card class="mt-6" title="Penukaran terakhir" description="Lima pengajuan penukaran terbaru." :padding="false">
        <x-slot name="actions">
            <a href="{{ route('redemptions.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">Lihat semua</a>
        </x-slot>

        @if ($recentRedemptions->isEmpty())
            <p class="px-5 py-4 text-sm text-ink-500">
                Belum ada penukaran. Pilih reward di atas saat saldo poinmu sudah cukup.
            </p>
        @else
            <ul class="divide-y divide-ink-200">
                @foreach ($recentRedemptions as $redemption)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-ink-900">{{ $redemption->reward->name }}</p>
                            <p class="mt-0.5 text-xs text-ink-500">
                                {{ $redemption->created_at->translatedFormat('j M Y, H:i') }}
                                · {{ number_format($redemption->points_spent, 0, ',', '.') }} poin
                            </p>
                        </div>
                        <span class="badge {{ $redemption->status->badge() }}">{{ $redemption->status->label() }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
</x-app-layout>
