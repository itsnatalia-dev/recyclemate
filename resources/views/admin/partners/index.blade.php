<x-app-layout>
    <x-slot name="title">Mitra & Pengguna</x-slot>

    <x-ui.page-header
        title="Mitra bank sampah"
        description="Kelola lokasi mitra, penanggung jawab, dan kategori sampah yang diterima."
    >
        <x-slot name="actions">
            <x-ui.button href="{{ route('admin.partners.create') }}">
                <x-ui.icon name="plus" class="h-4 w-4" />
                Tambah mitra
            </x-ui.button>
        </x-slot>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-ui.stat label="Total mitra" :value="number_format($totalCount, 0, ',', '.')" />
        <x-ui.stat label="Mitra aktif" :value="number_format($activeCount, 0, ',', '.')" hint="Tampil di direktori publik" />
        <x-ui.stat label="Total setoran" :value="number_format($depositCount, 0, ',', '.')" hint="Seluruh setoran ke mitra" />
    </div>

    <x-ui.card class="mt-6" :padding="false">
        <div class="card-header">
            <div>
                <h2 class="text-base font-semibold text-ink-900">Daftar mitra</h2>
                <p class="mt-0.5 text-sm text-ink-500">
                    {{ number_format($partners->total(), 0, ',', '.') }} mitra pada filter ini.
                </p>
            </div>

            <form method="GET" action="{{ route('admin.partners.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="sr-only">Cari mitra</label>
                    <input
                        id="q"
                        name="q"
                        type="search"
                        value="{{ $search }}"
                        placeholder="Cari lokasi atau akun…"
                        class="form-input w-48"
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
                    <a href="{{ route('admin.partners.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>
        </div>

        @if ($partners->isEmpty())
            <div class="p-5">
                <x-ui.empty-state
                    title="Tidak ada mitra"
                    description="Tambahkan lokasi mitra atau ubah filter pencarian."
                >
                    <x-slot name="action">
                        <x-ui.button href="{{ route('admin.partners.create') }}">Tambah mitra</x-ui.button>
                    </x-slot>
                </x-ui.empty-state>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Lokasi</th>
                            <th>Penanggung jawab</th>
                            <th class="text-right">Kategori</th>
                            <th class="text-right">Setoran</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($partners as $partner)
                            <tr>
                                <td>
                                    <p class="font-semibold text-ink-900">{{ $partner->location_name }}</p>
                                    <p class="mt-0.5 max-w-xs truncate text-xs text-ink-500">{{ $partner->address }}</p>
                                </td>
                                <td>
                                    <p class="text-sm text-ink-800">{{ $partner->user->name }}</p>
                                    <p class="text-xs text-ink-400">{{ $partner->user->email }}</p>
                                </td>
                                <td class="text-right">{{ number_format($partner->waste_categories_count, 0, ',', '.') }}</td>
                                <td class="text-right">{{ number_format($partner->deposits_count, 0, ',', '.') }}</td>
                                <td>
                                    @if ($partner->is_active)
                                        <x-ui.badge variant="success">Aktif</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="neutral">Nonaktif</x-ui.badge>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.partners.edit', $partner) }}" class="btn btn-secondary btn-sm">Edit</a>
                                        <form
                                            method="POST"
                                            action="{{ route('admin.partners.destroy', $partner) }}"
                                            onsubmit="return confirm('Hapus mitra {{ $partner->location_name }}? Tindakan ini tidak bisa dibatalkan.');"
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

            @if ($partners->hasPages())
                <div class="border-t border-ink-200 px-5 py-4">
                    {{ $partners->links() }}
                </div>
            @endif
        @endif
    </x-ui.card>

    <p class="mt-4 text-sm text-ink-500">
        Butuh akun mitra baru?
        <a href="{{ route('admin.users.create') }}" class="font-semibold text-brand-700 hover:underline">Buat akun pengguna</a>
        dengan peran mitra, lalu hubungkan ke lokasi di sini.
    </p>
</x-app-layout>
