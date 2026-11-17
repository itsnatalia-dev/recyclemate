<x-layouts.public
    :title="$category->name.' — Panduan Pemilahan'"
    :description="$category->description"
>
    @php
        $accent = $category->color ?? '#059669';
    @endphp

    <section class="border-b border-ink-200 bg-ink-50">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <nav class="flex flex-wrap items-center gap-2 text-sm text-ink-500" aria-label="Breadcrumb">
                <a href="{{ route('guide.index') }}" class="hover:text-brand-700">Panduan pemilahan</a>
                <span aria-hidden="true">/</span>
                <span class="font-medium text-ink-800">{{ $category->name }}</span>
            </nav>

            <div class="mt-6 flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                <div class="max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.category-chip :category="$category" />
                        @if ($category->is_recyclable)
                            <x-ui.badge variant="success">Dapat didaur ulang</x-ui.badge>
                        @else
                            <x-ui.badge variant="neutral">Bukan daur ulang</x-ui.badge>
                        @endif
                    </div>

                    <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-ink-900 sm:text-4xl">{{ $category->name }}</h1>
                    <p class="mt-3 text-base leading-relaxed text-ink-600">{{ $category->description }}</p>

                    @if ($category->examples)
                        <p class="mt-4 text-sm leading-relaxed text-ink-500">
                            <span class="font-semibold text-ink-700">Contoh barang:</span> {{ $category->examples }}
                        </p>
                    @endif
                </div>

                <div class="rounded-2xl border px-5 py-4 sm:min-w-48" style="border-color: {{ $accent }}33; background-color: {{ $accent }}0d;">
                    <p class="text-xs font-semibold uppercase tracking-wider" style="color: {{ $accent }};">Nilai poin</p>
                    @if ($category->points_per_kg > 0)
                        <p class="mt-1 text-3xl font-extrabold text-ink-900">{{ number_format($category->points_per_kg, 0, ',', '.') }}</p>
                        <p class="text-sm text-ink-600">poin per kilogram</p>
                    @else
                        <p class="mt-1 text-xl font-bold text-ink-900">Tanpa poin</p>
                        <p class="text-sm text-ink-600">Tetap disarankan dipilah</p>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <x-ui.card title="Cara memilah" description="Langkah singkat agar sampah diterima mitra.">
                    <div class="flex gap-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                            <x-ui.icon name="check" class="h-5 w-5" />
                        </span>
                        <p class="text-sm leading-relaxed text-ink-700">
                            {{ $category->sorting_guide ?? 'Pisahkan sampah ini dari jenis lain dan pastikan kondisinya bersih serta kering.' }}
                        </p>
                    </div>
                </x-ui.card>

                <x-ui.card title="Cara membersihkan" description="Persiapan sebelum disetorkan.">
                    <div class="flex gap-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                            <x-ui.icon name="recycle" class="h-5 w-5" />
                        </span>
                        <p class="text-sm leading-relaxed text-ink-700">
                            {{ $category->cleaning_guide ?? 'Bersihkan sisa isi, keringkan, lalu simpan di tempat yang tidak lembap.' }}
                        </p>
                    </div>
                </x-ui.card>

                <x-ui.alert type="warning">
                    Jangan mencampur sampah ini dengan residu seperti tisu bekas, puntung rokok, atau styrofoam kotor. Campuran yang tidak sesuai bisa membuat setoran ditolak mitra.
                </x-ui.alert>
            </div>

            <aside class="space-y-6">
                <x-ui.card title="Siap mencatat?">
                    <p class="text-sm leading-relaxed text-ink-600">
                        Catat sampah {{ Str::lower($category->name) }} yang sudah kamu pilah, lalu ajukan setoran ke mitra yang menerima kategori ini.
                    </p>
                    <div class="mt-4 flex flex-col gap-2">
                        @auth
                            @if (auth()->user()->isUser())
                                <x-ui.button href="{{ route('waste-items.create') }}" class="w-full justify-center">Catat sampah</x-ui.button>
                                <a href="{{ route('waste-items.index') }}" class="btn btn-secondary w-full justify-center">Lihat catatan saya</a>
                            @else
                                <x-ui.button href="{{ route(auth()->user()->homeRouteName()) }}" class="w-full justify-center">Buka dashboard</x-ui.button>
                            @endif
                        @else
                            <x-ui.button href="{{ route('register') }}" class="w-full justify-center">Daftar gratis</x-ui.button>
                            <a href="{{ route('login') }}" class="btn btn-secondary w-full justify-center">Sudah punya akun</a>
                        @endauth
                    </div>
                </x-ui.card>

                <x-ui.card title="Kategori lain">
                    <ul class="space-y-3">
                        @foreach ($related as $relatedCategory)
                            <li>
                                <a href="{{ route('guide.show', $relatedCategory) }}" class="flex items-center justify-between gap-3 rounded-lg px-2 py-1.5 transition hover:bg-ink-50">
                                    <x-ui.category-chip :category="$relatedCategory" />
                                    <span class="text-xs font-medium text-ink-500">
                                        {{ $relatedCategory->points_per_kg > 0 ? $relatedCategory->points_per_kg.' poin/kg' : 'Tanpa poin' }}
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ route('partners.index') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:underline">
                        Cari mitra bank sampah
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
                        </svg>
                    </a>
                </x-ui.card>
            </aside>
        </div>
    </section>
</x-layouts.public>
