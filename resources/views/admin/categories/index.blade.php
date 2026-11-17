<x-app-layout>
    <x-slot name="title">Kategori & Poin</x-slot>

    <x-ui.page-header
        title="Kategori & poin"
        description="Kelola katalog kategori sampah dan tarif poin per kilogram."
    >
        <x-slot name="actions">
            <x-ui.button href="{{ route('admin.categories.create') }}">
                <x-ui.icon name="plus" class="h-4 w-4" />
                Tambah kategori
            </x-ui.button>
        </x-slot>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-ui.stat label="Total kategori" :value="number_format($totalCount, 0, ',', '.')" />
        <x-ui.stat label="Aktif" :value="number_format($activeCount, 0, ',', '.')" hint="Tampil di katalog publik" />
        <x-ui.stat label="Nonaktif" :value="number_format($inactiveCount, 0, ',', '.')" hint="Disembunyikan dari warga" />
    </div>

    <x-ui.card class="mt-6" :padding="false">
        <div class="card-header">
            <div>
                <h2 class="text-base font-semibold text-ink-900">Daftar kategori</h2>
                <p class="mt-0.5 text-sm text-ink-500">
                    {{ number_format($categories->total(), 0, ',', '.') }} kategori pada filter ini.
                </p>
            </div>

            <form method="GET" action="{{ route('admin.categories.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="sr-only">Cari kategori</label>
                    <input
                        id="q"
                        name="q"
                        type="search"
                        value="{{ $search }}"
                        placeholder="Cari nama atau slug…"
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
                    <a href="{{ route('admin.categories.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>
        </div>

        @if ($categories->isEmpty())
            <div class="p-5">
                <x-ui.empty-state
                    title="Tidak ada kategori"
                    description="Tambahkan kategori pertama atau ubah filter pencarian."
                >
                    <x-slot name="action">
                        <x-ui.button href="{{ route('admin.categories.create') }}">Tambah kategori</x-ui.button>
                    </x-slot>
                </x-ui.empty-state>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th class="text-right">Poin/kg</th>
                            <th class="text-right">Catatan sampah</th>
                            <th class="text-right">Mitra</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $category->color ?? '#94a3b8' }}"></span>
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-ink-900">{{ $category->name }}</p>
                                            <p class="truncate text-xs text-ink-400">{{ $category->slug }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-right font-semibold">
                                    {{ number_format($category->points_per_kg, 0, ',', '.') }}
                                </td>
                                <td class="text-right">{{ number_format($category->waste_items_count, 0, ',', '.') }}</td>
                                <td class="text-right">{{ number_format($category->partners_count, 0, ',', '.') }}</td>
                                <td>
                                    @if ($category->is_active)
                                        <x-ui.badge variant="success">Aktif</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="neutral">Nonaktif</x-ui.badge>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-secondary btn-sm">Edit</a>
                                        <form
                                            method="POST"
                                            action="{{ route('admin.categories.destroy', $category) }}"
                                            onsubmit="return confirm('Hapus kategori {{ $category->name }}? Tindakan ini tidak bisa dibatalkan.');"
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

            @if ($categories->hasPages())
                <div class="border-t border-ink-200 px-5 py-4">
                    {{ $categories->links() }}
                </div>
            @endif
        @endif
    </x-ui.card>
</x-app-layout>
