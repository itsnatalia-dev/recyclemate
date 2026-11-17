<x-app-layout>
    <x-slot name="title">Riwayat & Dampak</x-slot>

    <x-ui.page-header
        title="Riwayat & dampak"
        description="Telusuri jejak setoranmu dan lihat dampak lingkungan yang sudah kamu buat."
    >
        <x-slot name="actions">
            <x-ui.button href="{{ route('history.points') }}" variant="secondary">Mutasi poin</x-ui.button>
            <x-ui.button href="{{ route('deposits.create') }}">
                <x-ui.icon name="plus" class="h-4 w-4" />
                Ajukan setoran
            </x-ui.button>
        </x-slot>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat
            label="Berat tersetor"
            :value="number_format($totalWeight, 2, ',', '.').' kg'"
            hint="Dari setoran yang sudah diverifikasi"
        />
        <x-ui.stat
            label="Poin diperoleh"
            :value="number_format($totalPoints, 0, ',', '.').' poin'"
            hint="Dihitung dari berat aktual"
        />
        <x-ui.stat
            label="Setoran selesai"
            :value="number_format($settledCount, 0, ',', '.')"
            hint="Sudah diverifikasi mitra"
        />
        <x-ui.stat
            label="Estimasi CO₂e"
            :value="number_format($co2eSaved, 1, ',', '.').' kg'"
            hint="0,5 kg CO₂e per kg sampah"
        />
    </div>

    @if ($settledCount === 0)
        <x-ui.alert type="info" class="mt-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p>
                    Dampakmu akan muncul di sini setelah mitra memverifikasi setoran pertama.
                    Catat sampahmu, lalu ajukan setoran ke mitra terdekat.
                </p>
                <x-ui.button href="{{ route('deposits.create') }}" variant="secondary" size="sm">Ajukan setoran</x-ui.button>
            </div>
        </x-ui.alert>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-5">
        <x-ui.card
            class="lg:col-span-3"
            title="Riwayat setoran"
            description="Semua pengajuan setoran, terbaru lebih dulu."
            :padding="false"
        >
            <x-slot name="actions">
                <form method="GET" action="{{ route('history.index') }}" class="flex items-center gap-2">
                    <label for="status" class="sr-only">Filter status setoran</label>
                    <select
                        id="status"
                        name="status"
                        onchange="this.form.submit()"
                        class="form-input w-auto py-1.5 text-xs"
                    >
                        <option value="">Semua status</option>
                        @foreach (\App\Enums\DepositStatus::cases() as $case)
                            <option value="{{ $case->value }}" @selected($status === $case)>{{ $case->label() }}</option>
                        @endforeach
                    </select>
                    <noscript>
                        <button type="submit" class="btn btn-secondary btn-sm">Terapkan</button>
                    </noscript>
                </form>
            </x-slot>

            @if ($deposits->isEmpty())
                <div class="p-5">
                    <x-ui.empty-state
                        title="{{ $status === null ? 'Belum ada setoran' : 'Tidak ada setoran dengan status ini' }}"
                        description="{{ $status === null ? 'Setoran yang kamu ajukan akan muncul di sini beserta status dan poinnya.' : 'Coba pilih status lain atau kembali ke semua status.' }}"
                    >
                        <x-slot name="action">
                            @if ($status === null)
                                <x-ui.button href="{{ route('deposits.create') }}">Ajukan setoran pertama</x-ui.button>
                            @else
                                <x-ui.button href="{{ route('history.index') }}" variant="secondary">Lihat semua setoran</x-ui.button>
                            @endif
                        </x-slot>
                    </x-ui.empty-state>
                </div>
            @else
                <ul class="divide-y divide-ink-200">
                    @foreach ($deposits as $deposit)
                        @php
                            $isSettled = in_array($deposit->status, [\App\Enums\DepositStatus::Verified, \App\Enums\DepositStatus::Completed], true);
                            $weight = $isSettled ? $deposit->total_actual_weight : $deposit->total_estimated_weight;
                            $points = $isSettled
                                ? $deposit->total_points
                                : ($deposit->status->isOpen() ? $deposit->estimatedPoints() : null);
                        @endphp

                        <li>
                            <a
                                href="{{ route('deposits.show', $deposit) }}"
                                class="flex flex-col gap-4 px-5 py-4 transition hover:bg-ink-50/70 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div class="flex min-w-0 items-start gap-3">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                                        <x-ui.icon :name="$deposit->method === \App\Enums\DepositMethod::Pickup ? 'truck' : 'store'" class="h-5 w-5" />
                                    </span>

                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-semibold text-ink-900">Setoran #{{ $deposit->id }}</p>
                                            <x-ui.status-badge :status="$deposit->status" />
                                        </div>
                                        <p class="mt-1 text-xs text-ink-500">
                                            {{ $deposit->partner->location_name }} · {{ $deposit->method->label() }}
                                        </p>
                                        <p class="mt-0.5 text-xs text-ink-400">
                                            Diajukan {{ $deposit->created_at->translatedFormat('j M Y, H:i') }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between gap-4 sm:justify-end">
                                    <div class="text-left sm:text-right">
                                        <p class="text-sm font-semibold text-ink-900">{{ number_format((float) $weight, 2, ',', '.') }} kg</p>
                                        <p class="text-xs text-ink-400">{{ $isSettled ? 'berat aktual' : 'estimasi berat' }}</p>
                                    </div>
                                    <div class="text-left sm:min-w-24 sm:text-right">
                                        <p class="text-sm font-semibold text-brand-700">
                                            {{ $points !== null ? number_format($points, 0, ',', '.').' poin' : '—' }}
                                        </p>
                                        <p class="text-xs text-ink-400">
                                            {{ $isSettled ? 'poin diterima' : ($points !== null ? 'estimasi poin' : 'tanpa poin') }}
                                        </p>
                                    </div>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if ($deposits->hasPages())
                    <div class="border-t border-ink-200 px-5 py-4">
                        {{ $deposits->links() }}
                    </div>
                @endif
            @endif
        </x-ui.card>

        <aside class="space-y-6 lg:col-span-2">
            <x-ui.card title="Dampak per kategori" description="Berat aktual sampah yang sudah kamu setorkan.">
                @if ($categoryImpact->isEmpty())
                    <p class="text-sm text-ink-500">
                        Belum ada kategori yang tercatat. Dampak per kategori dihitung dari setoran terverifikasi.
                    </p>
                @else
                    <ul class="space-y-4">
                        @foreach ($categoryImpact as $impact)
                            <li>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <x-ui.category-chip :category="$impact['category']" />
                                    <span class="text-sm font-semibold text-ink-900">
                                        {{ number_format($impact['weight'], 2, ',', '.') }} kg
                                    </span>
                                </div>

                                <div class="mt-2 h-2 overflow-hidden rounded-full bg-ink-100">
                                    <div class="h-full rounded-full bg-brand-500" style="width: {{ max($impact['share'], 2) }}%"></div>
                                </div>

                                <p class="mt-1.5 text-xs text-ink-500">
                                    {{ number_format($impact['share'], 1, ',', '.') }}% dari total berat
                                    · {{ number_format($impact['points'], 0, ',', '.') }} poin
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>

            <x-ui.card title="Tentang estimasi dampak">
                <p class="text-sm text-ink-600">
                    Estimasi CO₂e memakai faktor rata-rata
                    <span class="font-semibold text-ink-900">0,5 kg CO₂e per kg</span>
                    sampah daur ulang yang dialihkan dari TPA. Angka ini perkiraan kasar, bukan hasil pengukuran resmi.
                </p>
                <a href="{{ route('history.points') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:underline">
                    Lihat mutasi poin
                    <x-ui.icon name="chart" class="h-4 w-4" />
                </a>
            </x-ui.card>
        </aside>
    </div>
</x-app-layout>
