<x-app-layout>
    <x-slot name="title">Dashboard Admin</x-slot>

    <x-ui.page-header
        title="Dashboard Admin"
        description="Ringkasan pengguna, mitra, dan volume sampah platform."
    />

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-ui.stat label="Warga terdaftar" :value="number_format($residentCount, 0, ',', '.')" />
        <x-ui.stat label="Mitra aktif" :value="number_format($partnerCount, 0, ',', '.')" />
        <x-ui.stat label="Kategori aktif" :value="number_format($categoryCount, 0, ',', '.')" />
        <x-ui.stat label="Total setoran" :value="number_format($depositCount, 0, ',', '.')" />
        <x-ui.stat label="Berat tersetor" :value="number_format((float) $totalWeight, 2, ',', '.').' kg'" hint="Dari setoran terverifikasi" />
        <x-ui.stat label="Poin diberikan" :value="number_format((int) $totalPoints, 0, ',', '.')" hint="Akumulasi poin setoran" />
        <x-ui.stat label="Penukaran menunggu" :value="number_format($pendingRedemptions, 0, ',', '.')" hint="Perlu diproses admin" />
    </div>

    @if ($pendingRedemptions > 0)
        <x-ui.alert type="warning" class="mt-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p>
                    Ada <span class="font-semibold">{{ number_format($pendingRedemptions, 0, ',', '.') }} penukaran reward</span>
                    yang menunggu diproses.
                </p>
                <x-ui.button href="{{ route('admin.redemptions.index') }}" variant="secondary" size="sm">Proses penukaran</x-ui.button>
            </div>
        </x-ui.alert>
    @endif

    <x-ui.card
        class="mt-6"
        title="Estimasi vs berat aktual"
        description="Perbandingan berat yang diestimasikan warga dengan hasil timbangan mitra pada setoran terverifikasi."
    >
        <x-slot name="actions">
            <div class="flex items-center gap-3 text-xs font-medium text-ink-500">
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-brand-300"></span>
                    Estimasi
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-brand-600"></span>
                    Aktual
                </span>
            </div>
        </x-slot>

        <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-xl border border-ink-200 bg-ink-50/60 px-4 py-3">
                <p class="text-xs font-medium uppercase tracking-wide text-ink-400">Total estimasi</p>
                <p class="mt-1 text-lg font-bold tracking-tight text-ink-900">
                    {{ number_format($totalEstimatedWeight, 2, ',', '.') }}
                    <span class="text-sm font-semibold text-ink-500">kg</span>
                </p>
            </div>

            <div class="rounded-xl border border-brand-200 bg-brand-50/70 px-4 py-3">
                <p class="text-xs font-medium uppercase tracking-wide text-brand-700">Total aktual</p>
                <p class="mt-1 text-lg font-bold tracking-tight text-brand-800">
                    {{ number_format($totalActualWeight, 2, ',', '.') }}
                    <span class="text-sm font-semibold text-brand-700">kg</span>
                </p>
            </div>

            <div class="rounded-xl border border-ink-200 bg-white px-4 py-3">
                <p class="text-xs font-medium uppercase tracking-wide text-ink-400">Selisih</p>
                <p class="mt-1 text-lg font-bold tracking-tight text-ink-900">
                    {{ $weightVariance > 0 ? '+' : ($weightVariance < 0 ? '-' : '') }}{{ number_format(abs($weightVariance), 2, ',', '.') }}
                    <span class="text-sm font-semibold text-ink-500">kg</span>
                </p>
                <p class="mt-0.5 text-xs text-ink-400">
                    Akurasi {{ $weightAccuracy !== null ? number_format($weightAccuracy, 1, ',', '.').'%' : '—' }}
                </p>
            </div>
        </div>

        @if ($weightComparison->isEmpty())
            <div class="mt-4 rounded-xl border border-dashed border-ink-300 bg-ink-50/60 px-5 py-6 text-center">
                <p class="text-sm font-semibold text-ink-900">Belum ada data perbandingan</p>
                <p class="mt-1 text-sm text-ink-500">
                    Grafik muncul setelah mitra memverifikasi berat aktual setoran warga.
                </p>
            </div>
        @else
            <ul class="mt-4 divide-y divide-ink-100">
                @foreach ($weightComparison as $deposit)
                    @php
                        $estimated = (float) $deposit->total_estimated_weight;
                        $actual = (float) $deposit->total_actual_weight;
                        $estimatedWidth = max(2, min(100, round($estimated / $chartMaxWeight * 100, 1)));
                        $actualWidth = max(2, min(100, round($actual / $chartMaxWeight * 100, 1)));
                        $variance = round($actual - $estimated, 2);
                    @endphp

                    <li class="py-3 first:pt-0 last:pb-0">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-ink-900">
                                    Setoran #{{ $deposit->id }} · {{ $deposit->user->name }}
                                </p>
                                <p class="text-xs text-ink-400">{{ $deposit->updated_at?->translatedFormat('j M Y') }}</p>
                            </div>

                            <span class="badge {{ abs($variance) < 0.01 ? 'badge-success' : 'badge-warning' }}">
                                {{ $variance > 0 ? '+' : ($variance < 0 ? '-' : '') }}{{ number_format(abs($variance), 2, ',', '.') }} kg
                            </span>
                        </div>

                        <dl class="mt-2 space-y-1.5">
                            <div class="flex items-center gap-2">
                                <dt class="w-14 shrink-0 text-[11px] font-medium text-ink-500">Estimasi</dt>
                                <dd class="flex min-w-0 flex-1 items-center gap-2">
                                    <span
                                        class="relative h-3 flex-1 overflow-hidden rounded-full bg-ink-100"
                                        title="Estimasi setoran #{{ $deposit->id }}: {{ number_format($estimated, 2, ',', '.') }} kg"
                                    >
                                        <span
                                            class="absolute inset-y-0 left-0 rounded-full bg-gradient-to-r from-brand-200 to-brand-400 shadow-sm"
                                            style="width: {{ $estimatedWidth }}%"
                                        ></span>
                                    </span>
                                    <span class="w-16 shrink-0 text-right text-xs font-semibold text-ink-700">
                                        {{ number_format($estimated, 2, ',', '.') }} kg
                                    </span>
                                </dd>
                            </div>

                            <div class="flex items-center gap-2">
                                <dt class="w-14 shrink-0 text-[11px] font-medium text-ink-500">Aktual</dt>
                                <dd class="flex min-w-0 flex-1 items-center gap-2">
                                    <span
                                        class="relative h-3 flex-1 overflow-hidden rounded-full bg-ink-100"
                                        title="Berat aktual setoran #{{ $deposit->id }}: {{ number_format($actual, 2, ',', '.') }} kg"
                                    >
                                        <span
                                            class="absolute inset-y-0 left-0 rounded-full bg-gradient-to-r from-brand-500 to-brand-700 shadow-sm"
                                            style="width: {{ $actualWidth }}%"
                                        ></span>
                                    </span>
                                    <span class="w-16 shrink-0 text-right text-xs font-semibold text-ink-700">
                                        {{ number_format($actual, 2, ',', '.') }} kg
                                    </span>
                                </dd>
                            </div>
                        </dl>
                    </li>
                @endforeach
            </ul>

            <p class="mt-4 text-xs text-ink-400">
                Skala grafik mengikuti setoran terbesar ({{ number_format($chartMaxWeight, 2, ',', '.') }} kg).
                Arahkan kursor ke batang untuk melihat nilai lengkapnya.
            </p>
        @endif
    </x-ui.card>

    <x-ui.card
        class="mt-6"
        title="Durasi penyelesaian setoran"
        description="Sebaran waktu dari setoran diajukan hingga diverifikasi mitra dalam 7 hari terakhir, digambar vertikal seperti candlestick."
    >
        <x-slot name="actions">
            <span class="badge badge-info">
                {{ $durationWindowStart->translatedFormat('j M') }} – {{ now()->translatedFormat('j M Y') }}
            </span>
        </x-slot>

        @if ($durationStats === null)
            <div class="rounded-xl border border-dashed border-ink-300 bg-ink-50/60 px-5 py-6 text-center">
                <p class="text-sm font-semibold text-ink-900">Belum ada setoran terverifikasi</p>
                <p class="mt-1 text-sm text-ink-500">
                    Candlestick muncul setelah mitra memverifikasi setoran dalam 7 hari terakhir.
                </p>
            </div>
        @else
            @php
                $formatDuration = function (float $hours): string {
                    if ($hours < 1) {
                        return number_format($hours * 60, 0, ',', '.').' menit';
                    }

                    return number_format($hours, 1, ',', '.').' jam';
                };

                $formatAxis = function (float $hours): string {
                    if ($hours <= 0) {
                        return '0';
                    }

                    if ($hours < 1) {
                        return number_format($hours * 60, 0, ',', '.').' mnt';
                    }

                    if ($hours >= 24 && fmod($hours, 24.0) === 0.0) {
                        return number_format($hours / 24, 0, ',', '.').' hari';
                    }

                    return number_format($hours, $hours == floor($hours) ? 0 : 1, ',', '.').' jam';
                };

                $toPercent = fn (float $hours): float => max(0, min(100, round($hours / $durationAxisMax * 100, 2)));
                $q1Percent = $toPercent($durationStats['q1']);
                $q3Percent = $toPercent($durationStats['q3']);
                $medianPercent = $toPercent($durationStats['median']);
                $lowPercent = $toPercent($durationStats['whiskerLow']);
                $highPercent = $toPercent($durationStats['whiskerHigh']);
                $bodyHeight = max(2, $q3Percent - $q1Percent);
                $bodyBottom = min($q1Percent, 100 - $bodyHeight);
            @endphp

            <div class="grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl border border-ink-200 bg-ink-50/60 px-4 py-3">
                    <p class="text-xs font-medium uppercase tracking-wide text-ink-400">Setoran terverifikasi</p>
                    <p class="mt-1 text-lg font-bold tracking-tight text-ink-900">
                        {{ number_format($durationStats['count'], 0, ',', '.') }}
                        <span class="text-sm font-semibold text-ink-500">setoran</span>
                    </p>
                </div>

                <div class="rounded-xl border border-brand-200 bg-brand-50/70 px-4 py-3">
                    <p class="text-xs font-medium uppercase tracking-wide text-brand-700">Median durasi</p>
                    <p class="mt-1 text-lg font-bold tracking-tight text-brand-800">
                        {{ $formatDuration($durationStats['median']) }}
                    </p>
                    <p class="mt-0.5 text-xs text-brand-700">Separuh setoran selesai lebih cepat</p>
                </div>

                <div class="rounded-xl border border-ink-200 bg-white px-4 py-3">
                    <p class="text-xs font-medium uppercase tracking-wide text-ink-400">Rentang durasi</p>
                    <p class="mt-1 text-lg font-bold tracking-tight text-ink-900">
                        {{ $formatDuration($durationStats['min']) }} – {{ $formatDuration($durationStats['max']) }}
                    </p>
                    <p class="mt-0.5 text-xs text-ink-400">Tercepat – terlama</p>
                </div>
            </div>

            <div class="mt-5 rounded-xl border border-ink-200 bg-ink-50/50 px-4 py-5 sm:px-6">
                <div class="flex gap-3">
                    <div class="relative h-64 w-16 shrink-0">
                        @for ($tick = 0; $tick <= 4; $tick++)
                            <span
                                class="absolute right-0 -translate-y-1/2 text-[11px] font-medium text-ink-400"
                                style="bottom: {{ $tick * 25 }}%"
                            >{{ $formatAxis($durationAxisStep * $tick) }}</span>
                        @endfor
                    </div>

                    <div class="relative h-64 flex-1">
                        @for ($tick = 0; $tick <= 4; $tick++)
                            <div
                                class="absolute inset-x-0 border-t border-dashed {{ $tick === 0 ? 'border-ink-300' : 'border-ink-200' }}"
                                style="bottom: {{ $tick * 25 }}%"
                            ></div>
                        @endfor

                        <div class="absolute inset-y-0 left-1/2 w-24 -translate-x-1/2">
                            <div
                                class="absolute left-1/2 w-0.5 -translate-x-1/2 rounded-full bg-ink-400"
                                style="bottom: {{ $lowPercent }}%; height: {{ max(0.5, $highPercent - $lowPercent) }}%"
                                title="Rentang wajar {{ $formatDuration($durationStats['whiskerLow']) }} – {{ $formatDuration($durationStats['whiskerHigh']) }}"
                            ></div>

                            <div
                                class="absolute left-1/2 w-16 -translate-x-1/2 rounded-md border border-brand-600 bg-gradient-to-t from-brand-300 to-brand-100 shadow-md"
                                style="bottom: {{ $bodyBottom }}%; height: {{ $bodyHeight }}%"
                                title="Q1 {{ $formatDuration($durationStats['q1']) }} · Median {{ $formatDuration($durationStats['median']) }} · Q3 {{ $formatDuration($durationStats['q3']) }}"
                            ></div>

                            <div
                                class="absolute left-1/2 h-0.5 w-16 -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand-900 shadow-sm"
                                style="bottom: {{ $medianPercent }}%"
                                title="Median {{ $formatDuration($durationStats['median']) }}"
                            ></div>

                            @foreach ($durationStats['outliers'] as $outlier)
                                <div
                                    class="absolute left-1/2 h-3 w-3 -translate-x-1/2 translate-y-1/2 rounded-full border-2 border-white bg-rose-500 shadow"
                                    style="bottom: {{ $toPercent($outlier) }}%; margin-left: {{ (($loop->index % 3) - 1) * 10 }}px"
                                    title="Outlier: {{ $formatDuration($outlier) }}"
                                ></div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <p class="mt-2 text-center text-[11px] font-medium text-ink-400">7 hari terakhir</p>
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-ink-500">
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-3 w-3 rounded-sm bg-gradient-to-t from-brand-300 to-brand-100 ring-1 ring-brand-600"></span>
                    Body: Q1–Q3
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2.5 w-0.5 bg-brand-900"></span>
                    Median
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2.5 w-0.5 bg-ink-400"></span>
                    Wick: rentang wajar
                </span>
                @if ($durationStats['outliers'] !== [])
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2 w-2 rounded-full bg-rose-500"></span>
                        Outlier
                    </span>
                @endif
                <span class="text-ink-400">Arahkan kursor ke candle atau titik untuk detail.</span>
            </div>
        @endif
    </x-ui.card>

    <x-ui.card class="mt-6" title="Setoran terbaru" description="Lima pengajuan setoran terakhir di platform." :padding="false">
        @if ($recentDeposits->isEmpty())
            <div class="p-5">
                <x-ui.empty-state title="Belum ada setoran" description="Setoran warga akan tampil di sini setelah diajukan." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Warga</th>
                            <th>Mitra</th>
                            <th>Jadwal</th>
                            <th>Status</th>
                            <th class="text-right">Poin</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentDeposits as $deposit)
                            <tr>
                                <td class="font-medium text-ink-900">{{ $deposit->user->name }}</td>
                                <td>{{ $deposit->partner->location_name }}</td>
                                <td>{{ $deposit->scheduled_at->translatedFormat('j M Y, H:i') }}</td>
                                <td><x-ui.status-badge :status="$deposit->status" /></td>
                                <td class="text-right font-semibold">{{ number_format($deposit->total_points, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <a href="{{ route('admin.categories.index') }}" class="card card-body transition hover:border-brand-300 hover:shadow-md">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                <x-ui.icon name="tag" />
            </span>
            <p class="mt-3 text-sm font-semibold text-ink-900">Kategori & poin</p>
            <p class="mt-1 text-xs text-ink-500">Atur katalog kategori dan tarif poin per kilogram.</p>
        </a>

        <a href="{{ route('admin.partners.index') }}" class="card card-body transition hover:border-brand-300 hover:shadow-md">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                <x-ui.icon name="store" />
            </span>
            <p class="mt-3 text-sm font-semibold text-ink-900">Mitra bank sampah</p>
            <p class="mt-1 text-xs text-ink-500">Kelola lokasi mitra dan kategori yang diterima.</p>
        </a>

        <a href="{{ route('admin.users.index') }}" class="card card-body transition hover:border-brand-300 hover:shadow-md">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                <x-ui.icon name="users" />
            </span>
            <p class="mt-3 text-sm font-semibold text-ink-900">Pengguna</p>
            <p class="mt-1 text-xs text-ink-500">Buat akun dan atur peran warga, mitra, atau admin.</p>
        </a>

        <a href="{{ route('admin.rewards.index') }}" class="card card-body transition hover:border-brand-300 hover:shadow-md">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                <x-ui.icon name="gift" />
            </span>
            <p class="mt-3 text-sm font-semibold text-ink-900">Kelola reward</p>
            <p class="mt-1 text-xs text-ink-500">Atur hadiah, biaya poin, dan stok penukaran.</p>
        </a>
    </div>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-ink-200 bg-white px-5 py-4">
        <div>
            <p class="text-sm font-semibold text-ink-900">Butuh menelusuri aktivitas?</p>
            <p class="mt-0.5 text-xs text-ink-500">Log audit mencatat aksi warga, mitra, dan admin secara otomatis.</p>
        </div>
        <a href="{{ route('admin.activity.index') }}" class="btn btn-secondary btn-sm">Buka log aktivitas</a>
    </div>
</x-app-layout>
