@php
    $isSettled = in_array($deposit->status, [\App\Enums\DepositStatus::Verified, \App\Enums\DepositStatus::Completed], true);

    $statusHint = match ($deposit->status) {
        \App\Enums\DepositStatus::Submitted => 'Setoran baru menunggu konfirmasi. Periksa kategori dan jadwal sebelum menerima.',
        \App\Enums\DepositStatus::Confirmed => 'Setoran sudah dikonfirmasi. Timbang berat aktual saat barang diterima, lalu verifikasi.',
        \App\Enums\DepositStatus::PickingUp => 'Sedang dalam penjemputan. Verifikasi setelah sampah ditimbang.',
        \App\Enums\DepositStatus::Verified => 'Poin sudah otomatis ditambahkan ke saldo warga. Tandai selesai setelah serah terima.',
        \App\Enums\DepositStatus::Completed => 'Setoran selesai dan poin sudah diberikan.',
        \App\Enums\DepositStatus::Rejected => 'Setoran ditolak. Catatan sampah warga sudah dikembalikan ke draf.',
        \App\Enums\DepositStatus::Cancelled => 'Warga membatalkan setoran ini.',
    };

    $initialTotalWeight = 0.0;
    $initialTotalPoints = 0;

    if (! $isSettled) {
        foreach ($deposit->items as $item) {
            $initialWeight = (float) old('actual_weights.'.$item->id, $item->estimated_weight);
            $initialTotalWeight += $initialWeight;
            $initialTotalPoints += (int) round($initialWeight * $item->points_per_kg);
        }
    }
@endphp

<x-app-layout>
    <x-slot name="title">Setoran Masuk</x-slot>

    <x-ui.page-header
        title="Setoran #{{ $deposit->id }}"
        :description="$deposit->user->name.' · '.$deposit->scheduled_at->translatedFormat('j F Y, H:i')"
    >
        <x-slot name="actions">
            <a href="{{ route('partner.deposits.index') }}" class="btn btn-secondary">Kembali ke daftar</a>
        </x-slot>
    </x-ui.page-header>

    <x-ui.alert type="{{ $deposit->status === \App\Enums\DepositStatus::Rejected ? 'danger' : ($isSettled ? 'success' : 'info') }}">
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
            @can('verify', $deposit)
                <form id="verify-deposit-form" method="POST" action="{{ route('partner.deposits.verify', $deposit) }}">
                    @csrf

                    <x-ui.card title="Verifikasi berat aktual" description="Masukkan hasil timbangan. Poin dihitung otomatis dari tarif yang dikunci saat pengajuan." :padding="false">
                        <ul class="divide-y divide-ink-200">
                            @foreach ($deposit->items as $item)
                                @php
                                    $initialWeight = (float) old('actual_weights.'.$item->id, $item->estimated_weight);
                                    $rowPoints = (int) round($initialWeight * $item->points_per_kg);
                                @endphp

                                <li class="px-5 py-4" data-verify-row>
                                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="min-w-0">
                                            <x-ui.category-chip :category="$item->category" />
                                            <p class="mt-1.5 text-xs text-ink-500">
                                                Estimasi {{ number_format((float) $item->estimated_weight, 2, ',', '.') }} kg
                                                · {{ number_format($item->points_per_kg, 0, ',', '.') }} poin/kg
                                            </p>
                                        </div>

                                        <div class="flex items-center gap-3">
                                            <div>
                                                <label for="actual-weight-{{ $item->id }}" class="sr-only">
                                                    Berat aktual {{ $item->category->name }} dalam kilogram
                                                </label>
                                                <div class="flex items-center gap-2">
                                                    <input
                                                        id="actual-weight-{{ $item->id }}"
                                                        name="actual_weights[{{ $item->id }}]"
                                                        type="number"
                                                        step="0.01"
                                                        min="0.01"
                                                        max="9999.99"
                                                        inputmode="decimal"
                                                        value="{{ $initialWeight }}"
                                                        required
                                                        class="form-input w-28 text-right"
                                                        data-weight-input
                                                        data-rate="{{ $item->points_per_kg }}"
                                                    >
                                                    <span class="text-sm text-ink-500">kg</span>
                                                </div>
                                            </div>

                                            <div class="min-w-24 text-right">
                                                <p class="text-sm font-semibold text-brand-700" data-row-points>{{ number_format($rowPoints, 0, ',', '.') }}</p>
                                                <p class="text-xs text-ink-400">poin</p>
                                            </div>
                                        </div>
                                    </div>

                                    @error('actual_weights.'.$item->id)
                                        <p class="form-error">{{ $message }}</p>
                                    @enderror
                                </li>
                            @endforeach
                        </ul>

                        @error('actual_weights')
                            <div class="border-t border-rose-200 bg-rose-50 px-5 py-3 text-sm text-rose-700">{{ $message }}</div>
                        @enderror

                        <div class="flex flex-col gap-4 border-t border-ink-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex flex-wrap gap-6 text-sm">
                                <div>
                                    <p class="text-xs uppercase tracking-wider text-ink-500">Total berat</p>
                                    <p class="mt-0.5 font-semibold text-ink-900" data-total-weight>{{ number_format($initialTotalWeight, 2, ',', '.') }} kg</p>
                                </div>
                                <div>
                                    <p class="text-xs uppercase tracking-wider text-ink-500">Total poin</p>
                                    <p class="mt-0.5 font-semibold text-brand-700" data-total-points>{{ number_format($initialTotalPoints, 0, ',', '.') }} poin</p>
                                </div>
                            </div>

                            <x-ui.button type="submit">Verifikasi &amp; beri poin</x-ui.button>
                        </div>
                    </x-ui.card>
                </form>
            @else
                <x-ui.card title="Rincian kategori" description="Berat dan poin yang tercatat pada setoran ini." :padding="false">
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
                                            {{ $item->actual_weight !== null ? number_format((float) $item->actual_weight, 2, ',', '.').' kg' : '—' }}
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
                                        {{ $deposit->total_actual_weight !== null ? number_format((float) $deposit->total_actual_weight, 2, ',', '.').' kg' : '—' }}
                                    </td>
                                    <td class="px-4 py-3"></td>
                                    <td class="px-4 py-3 text-right text-sm font-bold text-brand-700">{{ number_format($deposit->total_points, 0, ',', '.') }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </x-ui.card>
            @endcan

            @can('reject', $deposit)
                <x-ui.card title="Tolak setoran" description="Kembalikan catatan sampah warga menjadi draf agar bisa diperbaiki.">
                    <form
                        method="POST"
                        action="{{ route('partner.deposits.reject', $deposit) }}"
                        onsubmit="return confirm('Tolak setoran ini? Catatan sampah warga akan dikembalikan ke draf.');"
                    >
                        @csrf
                        <label for="rejection_reason" class="form-label">
                            Alasan penolakan <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <textarea
                            id="rejection_reason"
                            name="rejection_reason"
                            rows="3"
                            maxlength="500"
                            required
                            class="form-input"
                            placeholder="Contoh: sampah masih bercampur dan belum dibersihkan."
                        >{{ old('rejection_reason') }}</textarea>
                        @error('rejection_reason')
                            <p class="form-error">{{ $message }}</p>
                        @enderror

                        <button type="submit" class="btn btn-danger mt-3">Tolak setoran</button>
                    </form>
                </x-ui.card>
            @endcan
        </div>

        <aside class="space-y-6">
            <x-ui.card title="Informasi setoran">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-ink-500">Status</dt>
                        <dd><x-ui.status-badge :status="$deposit->status" /></dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-ink-500">Warga</dt>
                        <dd class="text-right font-semibold text-ink-900">{{ $deposit->user->name }}</dd>
                    </div>
                    @if ($deposit->user->phone)
                        <div class="flex items-start justify-between gap-3">
                            <dt class="text-ink-500">Telepon</dt>
                            <dd class="text-right font-semibold text-ink-900">{{ $deposit->user->phone }}</dd>
                        </div>
                    @endif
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
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-ink-500">Estimasi berat</dt>
                        <dd class="text-right font-semibold text-ink-900">{{ number_format((float) $deposit->total_estimated_weight, 2, ',', '.') }} kg</dd>
                    </div>
                    @if ($deposit->total_actual_weight !== null)
                        <div class="flex items-start justify-between gap-3">
                            <dt class="text-ink-500">Berat aktual</dt>
                            <dd class="text-right font-semibold text-ink-900">{{ number_format((float) $deposit->total_actual_weight, 2, ',', '.') }} kg</dd>
                        </div>
                    @endif
                </dl>

                <div class="mt-4 rounded-xl bg-ink-50 px-4 py-3">
                    <p class="text-xs font-semibold uppercase tracking-wider text-ink-500">Poin diberikan</p>
                    <p class="mt-1 text-2xl font-extrabold tracking-tight text-brand-700">{{ number_format($deposit->total_points, 0, ',', '.') }} poin</p>
                    <p class="mt-1 text-xs text-ink-500">
                        {{ $isSettled ? 'Sudah masuk ke saldo warga.' : 'Belum diberikan sampai verifikasi.' }}
                    </p>
                </div>
            </x-ui.card>

            <x-ui.card title="Tindakan">
                <div class="space-y-3">
                    @can('confirm', $deposit)
                        <form method="POST" action="{{ route('partner.deposits.confirm', $deposit) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary w-full">Konfirmasi setoran</button>
                        </form>
                    @endcan

                    @can('startPickup', $deposit)
                        <form method="POST" action="{{ route('partner.deposits.pickup', $deposit) }}">
                            @csrf
                            <button type="submit" class="btn btn-secondary w-full">Mulai penjemputan</button>
                        </form>
                    @endcan

                    @can('complete', $deposit)
                        <form method="POST" action="{{ route('partner.deposits.complete', $deposit) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary w-full">Tandai setoran selesai</button>
                        </form>
                    @endcan

                    @if (! auth()->user()->can('confirm', $deposit) && ! auth()->user()->can('startPickup', $deposit) && ! auth()->user()->can('complete', $deposit) && ! auth()->user()->can('verify', $deposit) && ! auth()->user()->can('reject', $deposit))
                        <p class="text-sm text-ink-500">Tidak ada tindakan yang tersedia untuk status setoran ini.</p>
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card title="Alur singkat">
                <ol class="space-y-2.5 text-sm text-ink-600">
                    <li class="flex gap-2.5">
                        <span class="font-semibold text-ink-400">1.</span>
                        Konfirmasi setoran yang masuk.
                    </li>
                    <li class="flex gap-2.5">
                        <span class="font-semibold text-ink-400">2.</span>
                        Timbang berat aktual per kategori, lalu verifikasi. Poin masuk otomatis.
                    </li>
                    <li class="flex gap-2.5">
                        <span class="font-semibold text-ink-400">3.</span>
                        Tandai selesai setelah serah terima.
                    </li>
                </ol>
            </x-ui.card>
        </aside>
    </div>

    @can('verify', $deposit)
        @push('scripts')
            <script>
                (() => {
                    const form = document.getElementById('verify-deposit-form');

                    if (!form || form.dataset.pointsReady === 'true') {
                        return;
                    }

                    form.dataset.pointsReady = 'true';

                    const inputs = Array.from(form.querySelectorAll('[data-weight-input]'));
                    const totalWeightOutput = form.querySelector('[data-total-weight]');
                    const totalPointsOutput = form.querySelector('[data-total-points]');

                    const decimalNumber = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    const wholeNumber = new Intl.NumberFormat('id-ID');

                    const updateTotals = () => {
                        let totalWeight = 0;
                        let totalPoints = 0;

                        inputs.forEach((input) => {
                            const rate = Number.parseFloat(input.dataset.rate ?? '0') || 0;
                            const weight = Number.parseFloat(String(input.value).replace(',', '.')) || 0;
                            const points = Math.round(weight * rate);

                            totalWeight += weight;
                            totalPoints += points;

                            const row = input.closest('[data-verify-row]');
                            const rowOutput = row?.querySelector('[data-row-points]');

                            if (rowOutput) {
                                rowOutput.textContent = wholeNumber.format(points);
                            }
                        });

                        if (totalWeightOutput) {
                            totalWeightOutput.textContent = decimalNumber.format(totalWeight) + ' kg';
                        }

                        if (totalPointsOutput) {
                            totalPointsOutput.textContent = wholeNumber.format(totalPoints) + ' poin';
                        }
                    };

                    inputs.forEach((input) => {
                        input.addEventListener('input', updateTotals);
                    });

                    updateTotals();
                })();
            </script>
        @endpush
    @endcan
</x-app-layout>
