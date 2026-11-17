<x-layouts.public
    title="Panduan Pemilahan"
    description="Panduan memilah sampah per kategori: contoh barang, cara membersihkan, dan estimasi poin per kilogram."
>
    <section class="relative overflow-hidden border-b border-ink-200 bg-ink-50">
        <div class="pointer-events-none absolute -right-32 -top-32 h-80 w-80 rounded-full bg-brand-100 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-32 left-1/4 h-72 w-72 rounded-full bg-emerald-100/70 blur-3xl" aria-hidden="true"></div>

        <div class="relative mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16">
            <span class="badge badge-success">Katalog sampah</span>
            <h1 class="mt-4 max-w-2xl text-3xl font-extrabold leading-tight tracking-tight text-ink-900 sm:text-4xl">
                Kenali sampahmu sebelum menyetor
            </h1>
            <p class="mt-3 max-w-2xl text-base leading-relaxed text-ink-600">
                Setiap kategori punya contoh barang, cara pembersihan, dan nilai poin per kilogram. Panduan ini membantu sampahmu diterima mitra pada percobaan pertama.
            </p>

            <form method="GET" action="{{ route('guide.index') }}" class="mt-6 flex w-full max-w-xl flex-col gap-2 sm:flex-row" role="search">
                <label for="guide-search" class="sr-only">Cari kategori atau contoh sampah</label>
                <input
                    id="guide-search"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    class="form-input sm:flex-1"
                    placeholder="Cari kategori atau contoh sampah…"
                >
                <x-ui.button type="submit" class="shrink-0">Cari</x-ui.button>
            </form>

            @if ($search !== '')
                <p class="mt-3 text-sm text-ink-500">
                    Hasil untuk <span class="font-semibold text-ink-700">“{{ $search }}”</span> ·
                    <a href="{{ route('guide.index') }}" class="font-medium text-brand-700 hover:underline">Hapus pencarian</a>
                </p>
            @endif
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        @if ($categories->isEmpty())
            <x-ui.empty-state
                title="Kategori tidak ditemukan"
                description="Coba kata kunci lain, misalnya “botol”, “kertas”, atau “kaleng”."
            >
                <x-slot name="action">
                    <x-ui.button href="{{ route('guide.index') }}" variant="secondary">Lihat semua kategori</x-ui.button>
                </x-slot>
            </x-ui.empty-state>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($categories as $category)
                    <a
                        href="{{ route('guide.show', $category) }}"
                        class="group card card-body flex flex-col transition hover:border-brand-300 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <x-ui.category-chip :category="$category" />
                            @if ($category->points_per_kg > 0)
                                <span class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700">
                                    {{ number_format($category->points_per_kg, 0, ',', '.') }} poin/kg
                                </span>
                            @else
                                <x-ui.badge variant="neutral">Tanpa poin</x-ui.badge>
                            @endif
                        </div>

                        <h2 class="mt-4 text-lg font-bold text-ink-900 group-hover:text-brand-700">{{ $category->name }}</h2>
                        <p class="mt-1 text-sm leading-relaxed text-ink-600">{{ $category->description }}</p>

                        @if ($category->examples)
                            <p class="mt-3 text-xs leading-relaxed text-ink-500">
                                <span class="font-semibold text-ink-600">Contoh:</span> {{ $category->examples }}
                            </p>
                        @endif

                        <span class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700">
                            Lihat panduan
                            <svg class="h-4 w-4 transition group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
                            </svg>
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    <section class="border-t border-ink-200 bg-ink-50 py-12">
        <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <div>
                <h2 class="text-lg font-bold text-ink-900">Sudah tahu cara memilahnya?</h2>
                <p class="mt-1 text-sm text-ink-600">Buat akun untuk mencatat sampah dan mengajukan setoran ke mitra terdekat.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('partners.index') }}" class="btn btn-secondary">Lihat mitra</a>
                @auth
                    <x-ui.button href="{{ route('waste-items.create') }}">Catat sampah</x-ui.button>
                @else
                    <x-ui.button href="{{ route('register') }}">Daftar gratis</x-ui.button>
                @endauth
            </div>
        </div>
    </section>
</x-layouts.public>
