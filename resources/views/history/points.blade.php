<x-app-layout>
    <x-slot name="title">Mutasi Poin</x-slot>

    <x-ui.page-header
        title="Mutasi poin"
        description="Catatan poin masuk dan keluar dari saldo poinmu."
    >
        <x-slot name="actions">
            <x-ui.button href="{{ route('history.index') }}" variant="secondary">Riwayat & dampak</x-ui.button>
        </x-slot>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-ui.stat
            label="Saldo saat ini"
            :value="number_format($balance, 0, ',', '.').' poin'"
            hint="Poin yang bisa kamu gunakan"
        />
        <x-ui.stat
            label="Total poin masuk"
            :value="number_format($totalCredit, 0, ',', '.').' poin'"
            hint="Dari setoran terverifikasi"
        />
        <x-ui.stat
            label="Total poin keluar"
            :value="number_format($totalDebit, 0, ',', '.').' poin'"
            hint="Pemakaian poin tercatat"
        />
    </div>

    <x-ui.card
        class="mt-6"
        title="Riwayat mutasi"
        description="Buku mutasi poin bersifat permanen dan tidak dapat diubah."
        :padding="false"
    >
        @if ($entries->isEmpty())
            <div class="p-5">
                <x-ui.empty-state
                    title="Belum ada mutasi poin"
                    description="Poin akan tercatat di sini setelah mitra memverifikasi setoranmu."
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
                            <th>Tanggal</th>
                            <th>Keterangan</th>
                            <th>Jenis</th>
                            <th class="text-right">Jumlah</th>
                            <th class="text-right">Saldo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($entries as $entry)
                            @php
                                $isCredit = $entry->type === \App\Enums\LedgerType::Credit;
                            @endphp

                            <tr>
                                <td class="whitespace-nowrap">
                                    {{ $entry->created_at?->translatedFormat('j M Y, H:i') ?? '—' }}
                                </td>
                                <td>
                                    @if ($entry->deposit !== null)
                                        <a href="{{ route('deposits.show', $entry->deposit) }}" class="font-medium text-brand-700 hover:underline">
                                            {{ $entry->description ?? 'Poin dari setoran #'.$entry->deposit_id }}
                                        </a>
                                    @else
                                        {{ $entry->description ?? 'Mutasi poin' }}
                                    @endif
                                </td>
                                <td>
                                    <x-ui.badge :variant="$isCredit ? 'success' : 'danger'">{{ $entry->type->label() }}</x-ui.badge>
                                </td>
                                <td class="whitespace-nowrap text-right font-semibold {{ $isCredit ? 'text-brand-700' : 'text-rose-600' }}">
                                    {{ $isCredit ? '+' : '−' }}{{ number_format($entry->amount, 0, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap text-right font-semibold text-ink-900">
                                    {{ number_format($entry->balance_after, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($entries->hasPages())
                <div class="border-t border-ink-200 px-5 py-4">
                    {{ $entries->links() }}
                </div>
            @endif
        @endif
    </x-ui.card>
</x-app-layout>
