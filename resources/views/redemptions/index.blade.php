<x-app-layout>
    <x-slot name="title">Riwayat Penukaran</x-slot>

    <x-ui.page-header
        title="Riwayat penukaran"
        description="Pantau status penukaran reward dan poin yang sudah kamu pakai."
    >
        <x-slot name="actions">
            <x-ui.button href="{{ route('rewards.index') }}">
                <x-ui.icon name="gift" class="h-4 w-4" />
                Katalog reward
            </x-ui.button>
        </x-slot>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-ui.stat label="Saldo poin" :value="number_format($balance, 0, ',', '.').' poin'" hint="Poin yang tersedia saat ini" />
        <x-ui.stat label="Total penukaran" :value="number_format($totalCount, 0, ',', '.')" hint="Seluruh pengajuan penukaran" />
        <x-ui.stat label="Poin ditukar" :value="number_format($totalPoints, 0, ',', '.').' poin'" hint="Tidak termasuk yang dibatalkan" />
    </div>

    @if ($balance > 0)
        <x-ui.alert type="info" class="mt-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p>
                    Saldo poinmu <span class="font-semibold">{{ number_format($balance, 0, ',', '.') }} poin</span>.
                    Tukar dengan reward yang tersedia selama stok masih ada.
                </p>
                <x-ui.button href="{{ route('rewards.index') }}" variant="secondary" size="sm">Lihat reward</x-ui.button>
            </div>
        </x-ui.alert>
    @endif

    <x-ui.card class="mt-6" title="Daftar penukaran" description="Penukaran yang masih menunggu dapat dibatalkan." :padding="false">
        @if ($redemptions->isEmpty())
            <div class="p-5">
                <x-ui.empty-state
                    title="Belum ada penukaran"
                    description="Poin dari setoran terverifikasi bisa ditukar dengan voucher, merchandise, atau donasi pohon."
                >
                    <x-slot name="action">
                        <x-ui.button href="{{ route('rewards.index') }}">Buka katalog reward</x-ui.button>
                    </x-slot>
                </x-ui.empty-state>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Reward</th>
                            <th class="text-right">Poin</th>
                            <th>Diajukan</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($redemptions as $redemption)
                            <tr>
                                <td class="font-medium text-ink-900">{{ $redemption->reward->name }}</td>
                                <td class="text-right font-semibold">{{ number_format($redemption->points_spent, 0, ',', '.') }}</td>
                                <td class="whitespace-nowrap">{{ $redemption->created_at->translatedFormat('j M Y, H:i') }}</td>
                                <td>
                                    <span class="badge {{ $redemption->status->badge() }}">{{ $redemption->status->label() }}</span>
                                </td>
                                <td class="text-right">
                                    @can('cancel', $redemption)
                                        <form
                                            method="POST"
                                            action="{{ route('redemptions.cancel', $redemption) }}"
                                            onsubmit="return confirm('Batalkan penukaran {{ $redemption->reward->name }}? Poin akan dikembalikan ke saldo.');"
                                        >
                                            @csrf
                                            <button type="submit" class="btn btn-secondary btn-sm">Batalkan</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-ink-400">—</span>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($redemptions->hasPages())
                <div class="border-t border-ink-200 px-5 py-4">
                    {{ $redemptions->links() }}
                </div>
            @endif
        @endif
    </x-ui.card>
</x-app-layout>
