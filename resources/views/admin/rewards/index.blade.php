<x-app-layout>
    <x-slot name="title">Kelola Reward</x-slot>

    <x-ui.page-header
        title="Kelola reward"
        description="Atur katalog hadiah, biaya poin, dan ketersediaan stok."
    >
        <x-slot name="actions">
            <x-ui.button href="{{ route('admin.rewards.create') }}">
                <x-ui.icon name="plus" class="h-4 w-4" />
                Tambah reward
            </x-ui.button>
        </x-slot>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-ui.stat label="Total reward" :value="number_format($totalCount, 0, ',', '.')" />
        <x-ui.stat label="Reward aktif" :value="number_format($activeCount, 0, ',', '.')" hint="Tampil di katalog" />
        <x-ui.stat label="Total stok" :value="number_format($totalStock, 0, ',', '.')" hint="Seluruh unit yang tersedia" />
    </div>

    <x-ui.card class="mt-6" :padding="false">
        <div class="card-header">
            <div>
                <h2 class="text-base font-semibold text-ink-900">Katalog reward</h2>
                <p class="mt-0.5 text-sm text-ink-500">
                    {{ number_format($rewards->total(), 0, ',', '.') }} reward pada filter ini.
                </p>
            </div>

            <form method="GET" action="{{ route('admin.rewards.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="sr-only">Cari reward</label>
                    <input
                        id="q"
                        name="q"
                        type="search"
                        value="{{ $search }}"
                        placeholder="Cari nama reward…"
                        class="form-input w-44"
                    >
                </div>
                <div>
                    <label for="status" class="sr-only">Filter status</label>
                    <select id="status" name="status" class="form-input w-32">
                        <option value="">Semua status</option>
                        <option value="active" @selected($status === 'active')>Aktif</option>
                        <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-secondary btn-sm">Terapkan</button>
                @if ($search !== '' || $status !== '')
                    <a href="{{ route('admin.rewards.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>
        </div>

        @if ($rewards->isEmpty())
            <div class="p-5">
                <x-ui.empty-state
                    title="Tidak ada reward"
                    description="Tambahkan reward pertama atau ubah filter pencarian."
                >
                    <x-slot name="action">
                        <x-ui.button href="{{ route('admin.rewards.create') }}">Tambah reward</x-ui.button>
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
                            <th class="text-right">Stok</th>
                            <th class="text-right">Ditukar</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rewards as $reward)
                            <tr>
                                <td>
                                    <p class="font-semibold text-ink-900">{{ $reward->name }}</p>
                                    @if ($reward->description)
                                        <p class="mt-0.5 max-w-md truncate text-xs text-ink-500">{{ $reward->description }}</p>
                                    @endif
                                </td>
                                <td class="text-right font-semibold">{{ number_format($reward->points_cost, 0, ',', '.') }}</td>
                                <td class="text-right">
                                    @if ($reward->stock > 0)
                                        {{ number_format($reward->stock, 0, ',', '.') }}
                                    @else
                                        <span class="badge badge-warning">Habis</span>
                                    @endif
                                </td>
                                <td class="text-right">{{ number_format($reward->redemptions_count, 0, ',', '.') }}</td>
                                <td>
                                    @if ($reward->is_active)
                                        <x-ui.badge variant="success">Aktif</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="neutral">Nonaktif</x-ui.badge>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.rewards.edit', $reward) }}" class="btn btn-secondary btn-sm">Edit</a>
                                        <form
                                            method="POST"
                                            action="{{ route('admin.rewards.destroy', $reward) }}"
                                            onsubmit="return confirm('Hapus reward {{ $reward->name }}? Tindakan ini tidak bisa dibatalkan.');"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($rewards->hasPages())
                <div class="border-t border-ink-200 px-5 py-4">
                    {{ $rewards->links() }}
                </div>
            @endif
        @endif
    </x-ui.card>
</x-app-layout>
