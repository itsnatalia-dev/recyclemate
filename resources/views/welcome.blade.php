<x-layouts.public description="RecycleMate membantu kamu memilah, mencatat, dan menyetorkan sampah daur ulang ke mitra terdekat, lalu mengumpulkan poin dari setiap kilogram.">
    <section class="relative overflow-hidden">
        <div class="pointer-events-none absolute -right-40 -top-40 h-96 w-96 rounded-full bg-brand-100 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-32 left-1/3 h-80 w-80 rounded-full bg-emerald-50 blur-3xl" aria-hidden="true"></div>

        <div class="relative mx-auto grid max-w-7xl gap-12 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:items-center lg:px-8 lg:py-24">
            <div>
                <span class="badge badge-success">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    Platform pengelolaan sampah
                </span>

                <h1 class="mt-5 text-4xl font-extrabold leading-tight tracking-tight text-ink-900 sm:text-5xl">
                    Kelola sampah,<br>
                    <span class="text-brand-600">kumpulkan poin.</span>
                </h1>

                <p class="mt-5 max-w-xl text-base leading-relaxed text-ink-600">
                    Catat sampah daur ulangmu, ajukan setoran ke mitra bank sampah terdekat, dan lihat dampak nyata dari kebiasaan barumu. Poin masuk otomatis setelah mitra memverifikasi berat aktual.
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <x-ui.button href="{{ route('register') }}">Mulai sekarang</x-ui.button>
                    <x-ui.button href="{{ route('guide.index') }}" variant="secondary">Baca panduan pemilahan</x-ui.button>
                </div>

                <dl class="mt-10 grid max-w-lg grid-cols-3 gap-4">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Kategori</dt>
                        <dd class="mt-1 text-2xl font-bold text-ink-900">8</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Langkah setor</dt>
                        <dd class="mt-1 text-2xl font-bold text-ink-900">3</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Poin/kg</dt>
                        <dd class="mt-1 text-2xl font-bold text-ink-900">40–150</dd>
                    </div>
                </dl>
            </div>

            <div class="relative lg:justify-self-end">
                <div class="w-full max-w-md rounded-3xl border border-ink-200 bg-white p-6 shadow-xl shadow-brand-900/5">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-ink-400">Saldo poin</p>
                            <p class="mt-1 text-3xl font-extrabold tracking-tight text-ink-900">2.450</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                            <x-ui.icon name="gift" class="h-6 w-6" />
                        </span>
                    </div>

                    <div class="mt-6 space-y-3">
                        <div class="flex items-start justify-between gap-3 rounded-xl bg-ink-50 px-4 py-3">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <x-ui.icon name="recycle" class="h-5 w-5 text-brand-600" />
                                <div>
                                    <p class="text-sm font-semibold text-ink-800">Botol PET</p>
                                    <p class="text-xs text-ink-500">2,5 kg · 250 poin</p>
                                </div>
                            </div>
                            <x-ui.badge variant="success">Terverifikasi</x-ui.badge>
                        </div>
                        <div class="flex items-start justify-between gap-3 rounded-xl bg-ink-50 px-4 py-3">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <x-ui.icon name="history" class="h-5 w-5 text-sky-500" />
                                <div>
                                    <p class="text-sm font-semibold text-ink-800">Kardus bekas</p>
                                    <p class="text-xs text-ink-500">4 kg · 200 poin</p>
                                </div>
                            </div>
                            <x-ui.badge variant="info">Dikonfirmasi</x-ui.badge>
                        </div>
                        <div class="flex items-start justify-between gap-3 rounded-xl bg-ink-50 px-4 py-3">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <x-ui.icon name="truck" class="h-5 w-5 text-amber-500" />
                                <div>
                                    <p class="text-sm font-semibold text-ink-800">Penjemputan</p>
                                    <p class="text-xs text-ink-500">Besok, 09.00</p>
                                </div>
                            </div>
                            <x-ui.badge variant="warning">Dijadwalkan</x-ui.badge>
                        </div>
                    </div>

                    <div class="mt-6 rounded-xl bg-brand-800 px-4 py-3 text-sm text-brand-50">
                        Setoran terverifikasi menambah saldo poin secara otomatis.
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="cara-kerja" class="border-y border-ink-200 bg-ink-50 py-16 lg:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <h2 class="text-2xl font-bold tracking-tight text-ink-900 sm:text-3xl">Tiga langkah, sampah jadi poin</h2>
                <p class="mt-3 text-ink-600">Alur yang dirancang singkat agar kamu bisa menyetor tanpa ribet.</p>
            </div>

            <div class="mt-10 grid gap-6 md:grid-cols-3">
                <div class="card card-body">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                        <x-ui.icon name="trash" class="h-5 w-5" />
                    </span>
                    <h3 class="mt-4 text-base font-semibold text-ink-900">1. Catat sampahmu</h3>
                    <p class="mt-1 text-sm text-ink-600">Pilih kategori, isi estimasi berat, dan tambahkan foto bila perlu. Panduan pemilahan tersedia di setiap kategori.</p>
                </div>
                <div class="card card-body">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                        <x-ui.icon name="truck" class="h-5 w-5" />
                    </span>
                    <h3 class="mt-4 text-base font-semibold text-ink-900">2. Ajukan setoran</h3>
                    <p class="mt-1 text-sm text-ink-600">Antar sendiri atau minta dijemput. Pilih mitra yang menerima jenis sampahmu dan tentukan jadwal.</p>
                </div>
                <div class="card card-body">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                        <x-ui.icon name="gift" class="h-5 w-5" />
                    </span>
                    <h3 class="mt-4 text-base font-semibold text-ink-900">3. Dapatkan poin</h3>
                    <p class="mt-1 text-sm text-ink-600">Mitra menimbang dan memverifikasi. Poin dihitung dari berat aktual dan langsung masuk ke saldo.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="kategori" class="py-16 lg:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="max-w-2xl">
                    <h2 class="text-2xl font-bold tracking-tight text-ink-900 sm:text-3xl">Kenali kategori sampah</h2>
                    <p class="mt-3 text-ink-600">Setiap kategori punya panduan pemilahan dan nilai poin per kilogram yang transparan.</p>
                </div>
                <x-ui.button href="{{ route('guide.index') }}" variant="secondary" size="sm">Lihat panduan lengkap</x-ui.button>
            </div>

            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($categories as $category)
                    <a href="{{ route('guide.show', $category) }}" class="group card card-body transition hover:border-brand-300 hover:shadow-md">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <x-ui.category-chip :category="$category" />
                            <span class="text-sm font-bold text-ink-900">{{ $category->points_per_kg }} <span class="text-xs font-medium text-ink-400">poin/kg</span></span>
                        </div>
                        <p class="mt-4 text-sm font-semibold text-ink-900 group-hover:text-brand-700">{{ $category->name }}</p>
                        <p class="mt-1 text-sm leading-relaxed text-ink-600">{{ $category->description }}</p>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section id="manfaat" class="border-y border-ink-200 bg-brand-800 py-16 text-white lg:py-20">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-2 lg:items-center lg:px-8">
            <div>
                <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">Manfaat yang bisa kamu rasakan</h2>
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-brand-100">
                    RecycleMate bukan sekadar katalog informasi. Setiap setoran tercatat, terverifikasi, dan berdampak pada saldo poin serta pengurangan sampah ke TPA.
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <x-ui.button href="{{ route('register') }}" variant="secondary">Buat akun warga</x-ui.button>
                    <a href="{{ route('partners.index') }}" class="inline-flex items-center rounded-lg border border-white/30 px-4 py-2.5 text-sm font-semibold text-white hover:bg-white/10">Cari mitra terdekat</a>
                </div>
            </div>

            <dl class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-2xl bg-white/10 p-5">
                    <dt class="text-sm font-semibold text-brand-100">Manfaat ekonomi</dt>
                    <dd class="mt-2 text-sm text-white">Poin dari setiap kilogram sampah yang berhasil didaur ulang.</dd>
                </div>
                <div class="rounded-2xl bg-white/10 p-5">
                    <dt class="text-sm font-semibold text-brand-100">Manfaat lingkungan</dt>
                    <dd class="mt-2 text-sm text-white">Berkurangnya sampah yang berakhir di TPA.</dd>
                </div>
                <div class="rounded-2xl bg-white/10 p-5">
                    <dt class="text-sm font-semibold text-brand-100">Transparan</dt>
                    <dd class="mt-2 text-sm text-white">Riwayat berat aktual, poin, dan status setoran tercatat.</dd>
                </div>
                <div class="rounded-2xl bg-white/10 p-5">
                    <dt class="text-sm font-semibold text-brand-100">Terhubung mitra</dt>
                    <dd class="mt-2 text-sm text-white">Lokasi, jam buka, dan jenis sampah yang diterima jelas.</dd>
                </div>
            </dl>
        </div>
    </section>
</x-layouts.public>
