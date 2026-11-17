<x-app-layout>
    <x-slot name="title">Penukaran Reward</x-slot>

    <x-ui.page-header
        title="Penukaran reward"
        description="Proses penukaran poin warga: tandai dipenuhi setelah reward diserahkan, atau batalkan untuk mengembalikan poin."
    />

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Menunggu" :value="number_format($pendingCount, 0, ',', '.')" hint="Perlu diproses" />
        <x-ui.stat label="Dipenuhi" :value="number_format($fulfilledCount, 0, ',', '.')" hint="Sudah diserahkan" />
        <x-ui.stat label="Dibatalkan" :value="number_format($cancelledCount, 0, ',', '.')" hint="Poin dikembalikan" />
        <x-ui.stat label="Poin ditukar" :value="number_format($totalPointsSpent, 0, ',', '.')" hint="Tidak termasuk pembatalan" />
    </div>

    <x-ui.card class="mt-6" :padding="false">
        <div class="card-header">
            <div>
                <h2 class="text-base font-semibold text-ink-900">Daftar penukaran</h2>
                <p class="mt-0.5 text-sm text-ink-500">
                    {{ number_format($redemptions->total(), 0, ',', '.') }} penukaran pada filter ini.
                </p>
            </div>

            <form method="GET" action="{{ route('admin.redemptions.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="sr-only">Cari warga atau reward</label>
                    <input
                        id="q"
                        name="q"
                        type="search"
                        value="{{ $search }}"
                        placeholder="Cari warga / reward"
                        class="form-input w-48"
                    >
                </div>
                <div>
                    <label for="status" class="sr-only">Filter status</label>
                    <select id="status" name="status" class="form-input w-36">
                        @foreach ($filters as $value => $label)
                            <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-secondary btn-sm">Terapkan</button>
                @if ($search !== '' || $status !== 'pending')
                    <a href="{{ route('admin.redemptions.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>
        </div>

        @if ($redemptions->isEmpty())
            <div class="p-5">
                <x-ui.empty-state
                    title="Tidak ada penukaran"
                    description="Tidak ada penukaran yang cocok dengan filter saat ini."
                />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Warga</th>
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
                                <td>
                                    <p class="font-medium text-ink-900">{{ $redemption->user->name }}</p>
                                    <p class="text-xs text-ink-500">{{ $redemption->user->email }}</p>
                                </td>
                                <td>{{ $redemption->reward->name }}</td>
                                <td class="text-right font-semibold">{{ number_format($redemption->points_spent, 0, ',', '.') }}</td>
                                <td class="whitespace-nowrap">{{ $redemption->created_at->translatedFormat('j M Y, H:i') }}</td>
                                <td>
                                    <span class="badge {{ $redemption->status->badge() }}">{{ $redemption->status->label() }}</span>
                                </td>
                                <td class="text-right">
                                    @if ($redemption->status->isPending())
                                        <div class="flex items-center justify-end gap-2">
                                            <form
                                                method="POST"
                                                action="{{ route('admin.redemptions.fulfill', $redemption) }}"
                                                onsubmit="return confirm('Tandai penukaran {{ $redemption->reward->name }} sebagai dipenuhi?');"
                                            >
                                                @csrf
                                                <button type="submit" class="btn btn-primary btn-sm">Penuhi</button>
                                            </form>
                                            <form
                                                method="POST"
                                                action="{{ route('admin.redemptions.cancel', $redemption) }}"
                                                onsubmit="return confirm('Batalkan penukaran {{ $redemption->reward->name }}? Poin akan dikembalikan ke warga.');"
                                            >
                                                @csrf
                                                <button type="submit" class="btn btn-danger btn-sm">Batalkan</button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-xs text-ink-400">—</span>
                                    @endif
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
