<x-app-layout>
    <x-slot name="title">Rekap Sampah</x-slot>

    <x-ui.page-header
        title="Rekap sampah"
        description="Ringkasan berat aktual, poin, dan kategori sampah yang sudah diverifikasi di lokasimu."
    >
        <x-slot name="actions">
            <x-ui.button href="{{ route('partner.dashboard') }}" variant="secondary">Dashboard mitra</x-ui.button>
            <x-ui.button href="{{ route('partner.deposits.index') }}">
                <x-ui.icon name="truck" class="h-4 w-4" />
                Setoran masuk
            </x-ui.button>
        </x-slot>
    </x-ui.page-header>

    @if ($partner === null)
        <x-ui.empty-state
            title="Akun mitra belum terhubung"
            description="Akunmu memiliki peran mitra, tetapi belum terhubung ke lokasi bank sampah. Hubungi admin untuk melengkapi data lokasi."
        />
    @else
        <nav class="flex flex-wrap items-center gap-2" aria-label="Filter periode rekap">
            <span class="mr-1 text-sm font-medium text-ink-500">Periode</span>
            @foreach ($periods as $key => $label)
                <a
                    href="{{ route('partner.recap.index', ['periode' => $key]) }}"
                    class="inline-flex items-center gap-2 rounded-full px-3.5 py-2 text-sm font-medium transition {{ $activePeriod === $key ? 'bg-brand-600 text-white shadow-sm' : 'bg-white text-ink-600 ring-1 ring-ink-200 hover:bg-ink-50' }}"
                    @if ($activePeriod === $key) aria-current="page" @endif
                >
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat
                label="Setoran terverifikasi"
                :value="number_format($settledCount, 0, ',', '.')"
                hint="Setoran yang diverifikasi pada periode ini"
            />
            <x-ui.stat
                label="Berat aktual"
                :value="number_format($totalWeight, 2, ',', '.').' kg'"
                hint="Total hasil penimbangan mitra"
            />
            <x-ui.stat
                label="Poin diberikan"
                :value="number_format($totalPoints, 0, ',', '.').' poin'"
                hint="Poin yang sudah masuk ke warga"
            />
            <x-ui.stat
                label="Rata-rata berat"
                :value="number_format($averageWeight, 2, ',', '.').' kg'"
                hint="Rata-rata per setoran terverifikasi"
            />
        </div>

        @if ($recentDeposits->total() === 0)
            <div class="mt-6">
                <x-ui.empty-state
                    title="Belum ada setoran terverifikasi"
                    description="Rekap akan muncul setelah kamu memverifikasi setoran pada periode {{ $periods[$activePeriod] }}. Coba pilih periode lain atau proses setoran yang masuk."
                >
                    <x-slot name="action">
                        <x-ui.button href="{{ route('partner.deposits.index') }}">Buka setoran masuk</x-ui.button>
                    </x-slot>
                </x-ui.empty-state>
            </div>
        @else
            <div class="mt-6 grid gap-6 lg:grid-cols-5">
                <x-ui.card
                    class="lg:col-span-3"
                    title="Rekap per kategori"
                    description="Berat dan poin berdasarkan kategori sampah yang diverifikasi."
                >
                    @if ($categoryBreakdown->isEmpty())
                        <p class="text-sm text-ink-500">
                            Belum ada rincian kategori untuk periode ini.
                        </p>
                    @else
                        <ul class="space-y-4">
                            @foreach ($categoryBreakdown as $row)
                                <li>
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <x-ui.category-chip :category="$row['category']" />
                                        <span class="text-sm font-semibold text-ink-900">
                                            {{ number_format($row['weight'], 2, ',', '.') }} kg
                                        </span>
                                    </div>

                                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-ink-100">
                                        <div class="h-full rounded-full bg-gradient-to-r from-brand-400 to-brand-600" style="width: {{ max($row['share'], 2) }}%"></div>
                                    </div>

                                    <p class="mt-1.5 text-xs text-ink-500">
                                        {{ number_format($row['share'], 1, ',', '.') }}% dari total berat
                                        · {{ number_format($row['points'], 0, ',', '.') }} poin
                                    </p>
                                </li>
                            @endforeach
                        </ul>

                        <div class="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-ink-200 pt-4 text-sm">
                            <span class="font-medium text-ink-500">Total periode ini</span>
                            <span class="font-semibold text-ink-900">
                                {{ number_format($totalWeight, 2, ',', '.') }} kg
                                · {{ number_format($totalPoints, 0, ',', '.') }} poin
                            </span>
                        </div>
                    @endif
                </x-ui.card>

                <x-ui.card
                    class="lg:col-span-2"
                    title="Tren 6 bulan"
                    description="Berat aktual yang diverifikasi setiap bulan."
                >
                    <div class="flex h-44 items-end gap-2 sm:gap-3">
                        @foreach ($monthlyTrend as $month)
                            @php
                                $barHeight = $month['weight'] > 0
                                    ? max(4, round($month['weight'] / $trendMax * 100, 1))
                                    : 0;
                            @endphp

                            <div
                                class="flex h-full flex-1 flex-col items-center justify-end gap-1.5"
                                title="{{ $month['label'] }}: {{ number_format($month['weight'], 2, ',', '.') }} kg"
                            >
                                <span class="text-[10px] font-semibold text-ink-500">
                                    {{ $month['weight'] > 0 ? number_format($month['weight'], 1, ',', '.') : '—' }}
                                </span>
                                <div class="flex w-full flex-1 items-end">
                                    <div
                                        class="w-full rounded-t-md bg-gradient-to-t from-brand-600 to-brand-300 {{ $month['weight'] > 0 ? 'shadow-sm' : '' }}"
                                        style="height: {{ $barHeight }}%"
                                    ></div>
                                </div>
                                <span class="text-[11px] font-medium text-ink-400">{{ $month['short'] }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-ink-200 pt-4 text-sm">
                        <span class="font-medium text-ink-500">Total 6 bulan</span>
                        <span class="font-semibold text-ink-900">{{ number_format($trendTotal, 2, ',', '.') }} kg</span>
                    </div>
                </x-ui.card>
            </div>

            <x-ui.card
                class="mt-6"
                title="Setoran terverifikasi"
                description="Setoran pada periode {{ $periods[$activePeriod] }}, terbaru lebih dulu."
                :padding="false"
            >
                <ul class="divide-y divide-ink-200">
                    @foreach ($recentDeposits as $deposit)
                        <li>
                            <a
                                href="{{ route('partner.deposits.show', $deposit) }}"
                                class="flex flex-col gap-4 px-5 py-4 transition hover:bg-ink-50/70 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div class="flex min-w-0 items-start gap-3">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                                        <x-ui.icon name="recycle" class="h-5 w-5" />
                                    </span>

                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-semibold text-ink-900">{{ $deposit->user->name }}</p>
                                            <x-ui.status-badge :status="$deposit->status" />
                                        </div>
                                        <p class="mt-1 text-xs text-ink-500">
                                            Setoran #{{ $deposit->id }}
                                            · {{ number_format($deposit->items->count(), 0, ',', '.') }} kategori
                                        </p>
                                        <p class="mt-0.5 text-xs text-ink-400">
                                            Diverifikasi {{ $deposit->verified_at?->translatedFormat('j M Y, H:i') ?? '—' }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between gap-4 sm:justify-end">
                                    <div class="text-left sm:text-right">
                                        <p class="text-sm font-semibold text-ink-900">
                                            {{ number_format((float) $deposit->total_actual_weight, 2, ',', '.') }} kg
                                        </p>
                                        <p class="text-xs text-ink-400">berat aktual</p>
                                    </div>
                                    <div class="text-left sm:min-w-24 sm:text-right">
                                        <p class="text-sm font-semibold text-brand-700">
                                            {{ number_format($deposit->total_points, 0, ',', '.') }} poin
                                        </p>
                                        <p class="text-xs text-ink-400">poin diberikan</p>
                                    </div>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if ($recentDeposits->hasPages())
                    <div class="border-t border-ink-200 px-5 py-4">
                        {{ $recentDeposits->links() }}
                    </div>
                @endif
            </x-ui.card>
        @endif
    @endif
</x-app-layout>
