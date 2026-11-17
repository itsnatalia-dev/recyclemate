@php
    $statusHint = match ($deposit->status) {
        \App\Enums\DepositStatus::Submitted => 'Setoran sudah diajukan dan sedang menunggu konfirmasi mitra.',
        \App\Enums\DepositStatus::Confirmed => 'Mitra sudah mengonfirmasi jadwal. Datang atau siapkan sampah sesuai jadwal.',
        \App\Enums\DepositStatus::PickingUp => 'Mitra sedang dalam perjalanan menjemput sampahmu.',
        \App\Enums\DepositStatus::Verified => 'Berat aktual sudah diverifikasi dan poin otomatis masuk ke saldo.',
        \App\Enums\DepositStatus::Completed => 'Setoran selesai. Terima kasih sudah memilah sampahmu!',
        \App\Enums\DepositStatus::Rejected => 'Setoran ditolak mitra. Catatan sampah sudah dikembalikan ke draf.',
        \App\Enums\DepositStatus::Cancelled => 'Setoran ini kamu batalkan. Catatan sampah kembali menjadi draf.',
    };

    $linkedItems = \App\Models\WasteItem::query()
        ->where('deposit_id', $deposit->id)
        ->with('category')
        ->get();
@endphp

<x-app-layout>
    <x-slot name="title">Detail Setoran</x-slot>

    <x-ui.page-header
        title="Setoran #{{ $deposit->id }}"
        :description="$deposit->partner->location_name.' Â· '.$deposit->scheduled_at->translatedFormat('j F Y, H:i')"
    >
        <x-slot name="actions">
            <a href="{{ route('deposits.index') }}" class="btn btn-secondary">Kembali ke setoran</a>
        </x-slot>
    </x-ui.page-header>

    <x-ui.alert type="{{ $deposit->status === \App\Enums\DepositStatus::Rejected ? 'danger' : ($deposit->status === \App\Enums\DepositStatus::Cancelled ? 'warning' : 'info') }}">
        <p class="font-semibold">{{ $deposit->status->label() }}</p>
        <p class="mt-0.5">{{ $statusHint }}</p>
    </x-ui.alert>

    @if ($deposit->status === \App\Enums\DepositStatus::Rejected && $deposit->rejection_reason !== null)
        <x-ui.alert type="danger" class="mt-4">
            <p class="font-semibold">Alasan penolakan</p>
            <p class="mt-0.5">{{ $deposit->rejection_reason }}</p>
        </x-ui.alert>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card title="Rincian kategori" description="Berat aktual dan poin ditetapkan mitra saat verifikasi." :padding="false">
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead>
                            <tr>
                                <th>Kategori</th>
                                <th class="text-right">Estimasi</th>
                                <th class="text-right">Aktual</th>
                                <th class="text-right">Tarif</th>
                                <th class="text-right">Poin</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($deposit->items as $item)
                                <tr>
                                    <td><x-ui.category-chip :category="$item->category" /></td>
                                    <td class="text-right">{{ number_format((float) $item->estimated_weight, 2, ',', '.') }} kg</td>
                                    <td class="text-right">
                                        @if ($item->actual_weight !== null)
                                            <span class="font-semibold text-ink-900">{{ number_format((float) $item->actual_weight, 2, ',', '.') }} kg</span>
                                        @else
                                            <span class="text-ink-400">â€”</span>
                                        @endif
                                    </td>
                                    <td class="text-right">{{ number_format($item->points_per_kg, 0, ',', '.') }} poin/kg</td>
                                    <td class="text-right font-semibold">{{ number_format($item->points, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-ink-50">
                            <tr>
                                <td class="px-4 py-3 text-sm font-semibold text-ink-900">Total</td>
                                <td class="px-4 py-3 text-right text-sm font-semibold">{{ number_format((float) $deposit->total_estimated_weight, 2, ',', '.') }} kg</td>
                                <td class="px-4 py-3 text-right text-sm font-semibold">
                                    {{ $deposit->total_actual_weight !== null ? number_format((float) $deposit->total_actual_weight, 2, ',', '.').' kg' : 'â€”' }}
                                </td>
                                <td class="px-4 py-3"></td>
                                <td class="px-4 py-3 text-right text-sm font-bold text-brand-700">{{ number_format($deposit->total_points, 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </x-ui.card>

            @if ($linkedItems->isNotEmpty())
                <x-ui.card title="Catatan sampah terpakai" description="Catatan yang termasuk dalam setoran ini." :padding="false">
                    <ul class="divide-y divide-ink-200">
                        @foreach ($linkedItems as $wasteItem)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                                <div class="flex min-w-0 items-center gap-2">
                                    <x-ui.category-chip :category="$wasteItem->category" />
                                    <span class="text-sm text-ink-600">
                                        {{ number_format((float) $wasteItem->estimated_weight, 2, ',', '.') }} kg
                                        Â· {{ number_format($wasteItem->quantity, 0, ',', '.') }} item
                                    </span>
                                </div>
                                <span class="text-xs text-ink-400">Dicatat {{ $wasteItem->created_at->translatedFormat('j M Y') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif
        </div>

        <aside class="space-y-6">
            <x-ui.card title="Informasi setoran">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-ink-500">Status</dt>
                        <dd><x-ui.status-badge :status="$deposit->status" /></dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-ink-500">Mitra</dt>
                        <dd class="text-right font-semibold text-ink-900">{{ $deposit->partner->location_name }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-ink-500">Metode</dt>
                        <dd class="text-right font-semibold text-ink-900">{{ $deposit->method->label() }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-ink-500">Jadwal</dt>
                        <dd class="text-right font-semibold text-ink-900">{{ $deposit->scheduled_at->translatedFormat('j M Y, H:i') }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-ink-500">Diajukan</dt>
                        <dd class="text-right font-semibold text-ink-900">{{ $deposit->created_at->translatedFormat('j M Y, H:i') }}</dd>
                    </div>
                    @if ($deposit->cancelled_at !== null)
                        <div class="flex items-start justify-between gap-3">
                            <dt class="text-ink-500">Dibatalkan</dt>
                            <dd class="text-right font-semibold text-ink-900">{{ $deposit->cancelled_at->translatedFormat('j M Y, H:i') }}</dd>
                        </div>
                    @endif
                </dl>

                <div class="mt-4 rounded-xl bg-ink-50 px-4 py-3">
                    <p class="text-xs font-semibold uppercase tracking-wider text-ink-500">Poin setoran</p>
                    <p class="mt-1 text-2xl font-extrabold tracking-tight text-brand-700">{{ number_format($deposit->total_points, 0, ',', '.') }} poin</p>
                    <p class="mt-1 text-xs text-ink-500">
                        {{ $deposit->status === \App\Enums\DepositStatus::Verified || $deposit->status === \App\Enums\DepositStatus::Completed ? 'Sudah ditambahkan ke saldo.' : 'Menunggu verifikasi berat aktual oleh mitra.' }}
                    </p>
                </div>
            </x-ui.card>

            @can('cancel', $deposit)
                <x-ui.card title="Batalkan setoran" description="Hanya bisa dilakukan sebelum mitra memverifikasi berat aktual.">
                    <form
                        method="POST"
                        action="{{ route('deposits.cancel', $deposit) }}"
                        onsubmit="return confirm('Batalkan setoran ini? Catatan sampah akan kembali menjadi draf.');"
                    >
                        @csrf
                        <button type="submit" class="btn btn-danger w-full">Batalkan setoran</button>
                    </form>
                </x-ui.card>
            @endcan

            <x-ui.card title="Butuh bantuan?">
                <p class="text-sm text-ink-600">
                    Hubungi mitra tujuan bila jadwal perlu diubah. Nomor kontak tersedia di halaman direktori mitra.
                </p>
                <a href="{{ route('partners.index') }}" class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:underline">
                    Buka direktori mitra
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
                    </svg>
                </a>
            </x-ui.card>
        </aside>
    </div>
</x-app-layout>
