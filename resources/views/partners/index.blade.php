<x-layouts.public
    title="Mitra Bank Sampah"
    description="Temukan mitra bank sampah RecycleMate: lokasi, jam operasional, dan jenis sampah yang diterima."
>
    <section class="relative overflow-hidden border-b border-ink-200 bg-ink-50">
        <div class="pointer-events-none absolute -right-32 -top-32 h-80 w-80 rounded-full bg-brand-100 blur-3xl" aria-hidden="true"></div>

        <div class="relative mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16">
            <span class="badge badge-success">Jaringan mitra</span>
            <h1 class="mt-4 max-w-2xl text-3xl font-extrabold leading-tight tracking-tight text-ink-900 sm:text-4xl">
                Mitra bank sampah di sekitarmu
            </h1>
            <p class="mt-3 max-w-2xl text-base leading-relaxed text-ink-600">
                Setor sampah yang sudah dipilah ke mitra berikut. Perhatikan jenis sampah yang diterima dan jam operasional sebelum datang.
            </p>

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <x-ui.button href="{{ route('guide.index') }}" variant="secondary">Baca panduan pemilahan</x-ui.button>
                @guest
                    <x-ui.button href="{{ route('register') }}">Daftar untuk mengajukan setoran</x-ui.button>
                @endguest
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        @if ($partners->isEmpty())
            <x-ui.empty-state
                title="Belum ada mitra aktif"
                description="Mitra bank sampah akan tampil di sini setelah terdaftar dan aktif. Coba lagi nanti."
            />
        @else
            <div class="grid gap-5 lg:grid-cols-2">
                @foreach ($partners as $partner)
                    @php
                        $mapUrl = $partner->latitude !== null && $partner->longitude !== null
                            ? 'https://www.google.com/maps/search/?api=1&query='.$partner->latitude.','.$partner->longitude
                            : null;
                        $dayLabels = [
                            'monday' => 'Senin',
                            'tuesday' => 'Selasa',
                            'wednesday' => 'Rabu',
                            'thursday' => 'Kamis',
                            'friday' => 'Jumat',
                            'saturday' => 'Sabtu',
                            'sunday' => 'Minggu',
                        ];
                    @endphp

                    <article class="card overflow-hidden">
                        <div class="card-body">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="flex min-w-0 items-start gap-3">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                                        <x-ui.icon name="store" class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <h2 class="break-words text-base font-bold text-ink-900">{{ $partner->location_name }}</h2>
                                        <p class="mt-0.5 break-words text-sm text-ink-500">{{ $partner->address }}</p>
                                    </div>
                                </div>
                                <x-ui.badge variant="success" class="shrink-0">Aktif</x-ui.badge>
                            </div>

                            <div class="mt-5">
                                <p class="text-xs font-semibold uppercase tracking-wider text-ink-400">Kategori diterima</p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @forelse ($partner->wasteCategories as $category)
                                        <x-ui.category-chip :category="$category" />
                                    @empty
                                        <p class="text-sm text-ink-500">Belum ada kategori yang terdaftar.</p>
                                    @endforelse
                                </div>
                            </div>

                            @if ($partner->operating_hours)
                                <div class="mt-5">
                                    <p class="text-xs font-semibold uppercase tracking-wider text-ink-400">Jam operasional</p>
                                    <dl class="mt-2 grid gap-1.5 text-sm sm:grid-cols-2">
                                        @foreach ($partner->operating_hours as $day => $hours)
                                            <div class="flex items-center justify-between gap-3 rounded-lg bg-ink-50 px-3 py-1.5">
                                                <dt class="font-medium text-ink-600">{{ $dayLabels[$day] ?? Str::title($day) }}</dt>
                                                <dd class="text-ink-500">{{ $hours }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                </div>
                            @endif

                            <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-ink-100 pt-4">
                                @if ($mapUrl !== null)
                                    <a href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">
                                        <x-ui.icon name="store" class="h-4 w-4" />
                                        Buka di peta
                                    </a>
                                @endif

                                <a href="{{ route('guide.index') }}" class="btn btn-ghost btn-sm">Lihat panduan</a>

                                @auth
                                    @if (auth()->user()->isUser())
                                        <x-ui.button href="{{ route('waste-items.create') }}" size="sm" class="ml-auto">Catat sampah</x-ui.button>
                                    @endif
                                @else
                                    <x-ui.button href="{{ route('register') }}" size="sm" class="ml-auto">Daftar</x-ui.button>
                                @endauth
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.public>
