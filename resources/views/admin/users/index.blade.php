<x-app-layout>
    <x-slot name="title">Pengguna</x-slot>

    <x-ui.page-header
        title="Pengguna"
        description="Kelola akun warga, mitra, dan admin platform."
    >
        <x-slot name="actions">
            <x-ui.button href="{{ route('admin.users.create') }}">
                <x-ui.icon name="plus" class="h-4 w-4" />
                Buat akun
            </x-ui.button>
        </x-slot>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Total akun" :value="number_format($totalCount, 0, ',', '.')" />
        <x-ui.stat label="Warga" :value="number_format((int) ($roleCounts['user'] ?? 0), 0, ',', '.')" />
        <x-ui.stat label="Mitra" :value="number_format((int) ($roleCounts['partner'] ?? 0), 0, ',', '.')" />
        <x-ui.stat label="Admin" :value="number_format((int) ($roleCounts['admin'] ?? 0), 0, ',', '.')" />
    </div>

    <x-ui.card class="mt-6" :padding="false">
        <div class="card-header">
            <div>
                <h2 class="text-base font-semibold text-ink-900">Daftar akun</h2>
                <p class="mt-0.5 text-sm text-ink-500">
                    {{ number_format($users->total(), 0, ',', '.') }} akun pada filter ini.
                </p>
            </div>

            <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="sr-only">Cari pengguna</label>
                    <input
                        id="q"
                        name="q"
                        type="search"
                        value="{{ $search }}"
                        placeholder="Cari nama, email, atau HP…"
                        class="form-input w-52"
                    >
                </div>
                <div>
                    <label for="role" class="sr-only">Filter peran</label>
                    <select id="role" name="role" class="form-input w-32">
                        <option value="">Semua peran</option>
                        @foreach (\App\Enums\UserRole::cases() as $option)
                            <option value="{{ $option->value }}" @selected($role === $option->value)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-secondary btn-sm">Terapkan</button>
                @if ($search !== '' || $role !== '')
                    <a href="{{ route('admin.users.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>
        </div>

        @if ($users->isEmpty())
            <div class="p-5">
                <x-ui.empty-state
                    title="Tidak ada akun"
                    description="Ubah filter pencarian atau buat akun baru."
                >
                    <x-slot name="action">
                        <x-ui.button href="{{ route('admin.users.create') }}">Buat akun</x-ui.button>
                    </x-slot>
                </x-ui.empty-state>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Akun</th>
                            <th class="text-right">Setoran</th>
                            <th class="text-right">Catatan</th>
                            <th>Terhubung ke</th>
                            <th>Peran</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $account)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-100 text-sm font-semibold text-brand-700">
                                            {{ Str::of($account->name)->substr(0, 1)->upper() }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-ink-900">
                                                {{ $account->name }}
                                                @if ($account->is(auth()->user()))
                                                    <span class="badge badge-info ml-1">Kamu</span>
                                                @endif
                                            </p>
                                            <p class="truncate text-xs text-ink-500">{{ $account->email }}</p>
                                            @if ($account->phone)
                                                <p class="text-xs text-ink-400">{{ $account->phone }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="text-right">{{ number_format($account->deposits_count, 0, ',', '.') }}</td>
                                <td class="text-right">{{ number_format($account->waste_items_count, 0, ',', '.') }}</td>
                                <td>
                                    @if ($account->partner !== null)
                                        <a href="{{ route('admin.partners.edit', $account->partner) }}" class="text-sm font-medium text-brand-700 hover:underline">
                                            {{ $account->partner->location_name }}
                                        </a>
                                    @else
                                        <span class="text-sm text-ink-400">—</span>
                                    @endif
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('admin.users.role', $account) }}" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <label for="role-{{ $account->id }}" class="sr-only">Peran {{ $account->name }}</label>
                                        <select id="role-{{ $account->id }}" name="role" class="form-input w-28">
                                            @foreach (\App\Enums\UserRole::cases() as $option)
                                                <option value="{{ $option->value }}" @selected($account->role === $option)>{{ $option->label() }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn-secondary btn-sm">Ubah</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="border-t border-ink-200 px-5 py-4">
                    {{ $users->links() }}
                </div>
            @endif
        @endif
    </x-ui.card>

    <p class="mt-4 text-sm text-ink-500">
        Menurunkan peran akun mitra akan otomatis menonaktifkan lokasi mitranya agar tidak tampil di direktori. Admin terakhir juga tidak bisa diturunkan.
    </p>
</x-app-layout>
