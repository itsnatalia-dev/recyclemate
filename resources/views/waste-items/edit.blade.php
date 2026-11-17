@php
    $initialCategory = $categories->firstWhere('id', (int) old('waste_category_id', $wasteItem->waste_category_id));
    $initialWeight = (float) old('estimated_weight', $wasteItem->estimated_weight);
    $initialQuantity = (int) old('quantity', $wasteItem->quantity);
    $initialPoints = $initialCategory !== null ? (int) round($initialWeight * $initialCategory->points_per_kg) : 0;
@endphp

<x-app-layout>
    <x-slot name="title">Edit Catatan Sampah</x-slot>

    <x-ui.page-header
        title="Edit catatan sampah"
        description="Perbarui detail sampah selama catatan belum diajukan ke mitra."
    >
        <x-slot name="actions">
            <a href="{{ route('waste-items.index') }}" class="btn btn-secondary">Kembali ke daftar</a>
        </x-slot>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <form id="waste-item-form" method="POST" action="{{ route('waste-items.update', $wasteItem) }}" enctype="multipart/form-data" class="card">
                @csrf
                @method('PUT')

                <div class="card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Detail sampah</h2>
                        <p class="mt-0.5 text-sm text-ink-500">Dibuat {{ $wasteItem->created_at->translatedFormat('j F Y, H:i') }}.</p>
                    </div>
                </div>

                <div class="card-body">
                    @include('waste-items.partials.form', ['wasteItem' => $wasteItem])
                </div>

                <div class="flex flex-wrap items-center gap-3 border-t border-ink-200 px-5 py-4">
                    <x-ui.button type="submit">Simpan perubahan</x-ui.button>
                    <a href="{{ route('waste-items.index') }}" class="btn btn-ghost">Batal</a>
                </div>
            </form>
        </div>

        <aside class="space-y-6">
            <x-ui.card title="Ringkasan estimasi" description="Perkiraan sebelum verifikasi mitra.">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-ink-500">Kategori</dt>
                        <dd class="font-semibold text-ink-900" data-summary-category>{{ $initialCategory?->name ?? $wasteItem->category->name }}</dd>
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
                    Catatan hanya bisa diubah selama berstatus draf. Setelah diajukan, hubungi mitra untuk perubahan.
                </p>
            </x-ui.card>

            <x-ui.alert type="info">
                Ingin mengganti kategori? Pilih kategori lain di formulir. Foto lama akan diganti bila kamu mengunggah foto baru.
            </x-ui.alert>
        </aside>
    </div>
</x-app-layout>
