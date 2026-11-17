<x-app-layout>
    <x-slot name="title">Log Aktivitas</x-slot>

    <x-ui.page-header
        title="Log aktivitas"
        description="Jejak audit aksi penting yang terjadi di platform. Log bersifat baca saja."
    >
        <x-slot name="actions">
            <span class="badge badge-neutral">{{ number_format($totalCount, 0, ',', '.') }} entri</span>
        </x-slot>
    </x-ui.page-header>

    <x-ui.card :padding="false">
        <div class="border-b border-ink-200 px-5 py-4">
            <form method="GET" action="{{ route('admin.activity.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                <div class="lg:col-span-2">
                    <label for="q" class="form-label">Cari aksi</label>
                    <input
                        id="q"
                        name="q"
                        type="search"
                        value="{{ $search }}"
                        placeholder="Contoh: deposit.verified"
                        class="form-input"
                    >
                </div>

                <div>
                    <label for="action" class="form-label">Jenis aksi</label>
                    <select id="action" name="action" class="form-input">
                        <option value="">Semua aksi</option>
                        @foreach ($actions as $option)
                            <option value="{{ $option }}" @selected($action === $option)>
                                {{ $labels[$option] ?? $option }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="user_id" class="form-label">Pengguna</label>
                    <select id="user_id" name="user_id" class="form-input">
                        <option value="">Semua pengguna</option>
                        @foreach ($users as $account)
                            <option value="{{ $account->id }}" @selected($userId === $account->id)>{{ $account->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="from" class="form-label">Dari tanggal</label>
                    <input id="from" name="from" type="date" value="{{ $from }}" class="form-input">
                </div>

                <div>
                    <label for="to" class="form-label">Sampai tanggal</label>
                    <input id="to" name="to" type="date" value="{{ $to }}" class="form-input">
                </div>

                <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-6">
                    <button type="submit" class="btn btn-secondary btn-sm">Terapkan filter</button>
                    @if ($search !== '' || $action !== '' || $userId > 0 || $from !== null || $to !== null)
                        <a href="{{ route('admin.activity.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        @if ($logs->isEmpty())
            <div class="p-5">
                <x-ui.empty-state
                    title="Belum ada aktivitas"
                    description="Aktivitas akan tercatat otomatis saat warga, mitra, atau admin melakukan aksi penting."
                />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Aksi</th>
                            <th>Subjek</th>
                            <th>Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            @php
                                $subjectName = match ($log->subject_type) {
                                    \App\Models\Deposit::class => 'Setoran',
                                    \App\Models\WasteItem::class => 'Catatan sampah',
                                    \App\Models\WasteCategory::class => 'Kategori',
                                    \App\Models\Partner::class => 'Mitra',
                                    \App\Models\Reward::class => 'Reward',
                                    \App\Models\User::class => 'Akun',
                                    default => $log->subject_type !== null ? class_basename($log->subject_type) : null,
                                };
                            @endphp

                            <tr>
                                <td class="whitespace-nowrap">
                                    <p class="text-sm font-medium text-ink-900">{{ $log->created_at?->translatedFormat('j M Y') }}</p>
                                    <p class="text-xs text-ink-400">{{ $log->created_at?->format('H:i') }} WIB</p>
                                </td>
                                <td>
                                    @if ($log->user !== null)
                                        <p class="text-sm text-ink-800">{{ $log->user->name }}</p>
                                        <p class="text-xs text-ink-400">{{ $log->user->role->label() }}</p>
                                    @else
                                        <span class="text-sm text-ink-400">Sistem</span>
                                    @endif
                                </td>
                                <td>
                                    <x-ui.badge variant="info">{{ $labels[$log->action] ?? $log->action }}</x-ui.badge>
                                </td>
                                <td class="whitespace-nowrap text-sm">
                                    @if ($subjectName !== null)
                                        {{ $subjectName }}@if ($log->subject_id !== null) #{{ $log->subject_id }}@endif
                                    @else
                                        <span class="text-ink-400">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if (! empty($log->properties))
                                        <details class="text-sm">
                                            <summary class="cursor-pointer text-xs font-semibold text-brand-700">Lihat detail</summary>
                                            <pre class="mt-2 max-w-md overflow-x-auto rounded-lg bg-ink-50 p-3 text-xs text-ink-700">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                        </details>
                                    @else
                                        <span class="text-xs text-ink-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="border-t border-ink-200 px-5 py-4">
                    {{ $logs->links() }}
                </div>
            @endif
        @endif
    </x-ui.card>
</x-app-layout>
