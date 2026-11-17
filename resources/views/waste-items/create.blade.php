@php
    $initialCategory = $categories->firstWhere('id', (int) old('waste_category_id'));
    $initialWeight = (float) old('estimated_weight', 0);
    $initialQuantity = (int) old('quantity', 1);
    $initialPoints = $initialCategory !== null ? (int) round($initialWeight * $initialCategory->points_per_kg) : 0;
@endphp

<x-app-layout>
    <x-slot name="title">Catat Sampah</x-slot>

    <x-ui.page-header
        title="Catat sampah"
        description="Tambahkan sampah yang sudah kamu pilah ke catatan sebelum diajukan ke mitra."
    >
        <x-slot name="actions">
            <a href="{{ route('waste-items.index') }}" class="btn btn-secondary">Kembali ke daftar</a>
        </x-slot>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <form id="waste-item-form" method="POST" action="{{ route('waste-items.store') }}" enctype="multipart/form-data" class="card">
                @csrf

                <div class="card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Detail sampah</h2>
                        <p class="mt-0.5 text-sm text-ink-500">Semua catatan tersimpan sebagai draf dan bisa diubah kapan saja.</p>
                    </div>
                </div>

                <div class="card-body">
                    @include('waste-items.partials.form')
                </div>

                <div class="flex flex-wrap items-center gap-3 border-t border-ink-200 px-5 py-4">
                    <x-ui.button type="submit">Simpan catatan</x-ui.button>
                    <a href="{{ route('waste-items.index') }}" class="btn btn-ghost">Batal</a>
                </div>
            </form>
        </div>

        <aside class="space-y-6">
            <x-ui.card title="Ringkasan estimasi" description="Perkiraan sebelum verifikasi mitra.">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-ink-500">Kategori</dt>
                        <dd class="font-semibold text-ink-900" data-summary-category>{{ $initialCategory?->name ?? 'Belum dipilih' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-ink-500">Berat</dt>
                        <dd class="font-semibold text-ink-900" data-summary-weight>{{ number_format($initialWeight, 2, ',', '.') }} kg</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-ink-500">Jumlah item</dt>
                        <dd class="font-semibold text-ink-900" data-summary-quantity>{{ number_format($initialQuantity, 0, ',', '.') }} item</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-ink-500">Tarif</dt>
                        <dd class="font-semibold text-ink-900" data-summary-rate>
                            {{ $initialCategory !== null ? number_format($initialCategory->points_per_kg, 0, ',', '.').' poin/kg' : 'Belum dipilih' }}
                        </dd>
                    </div>
                </dl>

                <div class="mt-4 rounded-xl bg-brand-50 px-4 py-3">
                    <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">Estimasi poin</p>
                    <p class="mt-1 text-2xl font-extrabold tracking-tight text-brand-800" data-estimated-points>{{ number_format($initialPoints, 0, ',', '.') }} poin</p>
                </div>

                <p class="mt-3 text-xs leading-relaxed text-ink-500">
                    Poin final dihitung dari berat aktual saat mitra memverifikasi setoran. Estimasi ini hanya gambaran awal.
                </p>
            </x-ui.card>

            <x-ui.card title="Tips cepat">
                <ul class="space-y-3 text-sm text-ink-600">
                    <li class="flex gap-2.5">
                        <x-ui.icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-600" />
                        Pastikan sampah bersih dan kering agar diterima mitra.
                    </li>
                    <li class="flex gap-2.5">
                        <x-ui.icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-600" />
                        Pisahkan tutup, label, atau bagian yang berbeda jenis.
                    </li>
                    <li class="flex gap-2.5">
                        <x-ui.icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-600" />
                        Timbang sampah bila punya timbangan dapur agar estimasi lebih akurat.
                    </li>
                </ul>

                <a href="{{ route('guide.index') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:underline">
                    Buka panduan pemilahan
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
                    </svg>
                </a>
            </x-ui.card>
        </aside>
    </div>
</x-app-layout>
