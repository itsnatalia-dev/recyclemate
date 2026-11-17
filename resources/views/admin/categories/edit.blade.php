<x-app-layout>
    <x-slot name="title">Edit Kategori</x-slot>

    <x-ui.page-header
        title="Edit kategori"
        description="Perbarui tarif poin atau panduan untuk {{ $category->name }}."
    >
        <x-slot name="actions">
            <a href="{{ route('admin.categories.index') }}" class="btn btn-secondary">Kembali ke daftar</a>
        </x-slot>
    </x-ui.page-header>

    <div class="mb-5 grid gap-4 sm:grid-cols-2">
        <x-ui.stat label="Dipakai catatan sampah" :value="number_format($category->waste_items_count, 0, ',', '.')" hint="Perubahan tarif tidak mengubah setoran lama" />
        <x-ui.stat label="Mitra menerima" :value="number_format($category->partners_count, 0, ',', '.')" hint="Lokasi mitra yang menerima kategori ini" />
    </div>

    <form method="POST" action="{{ route('admin.categories.update', $category) }}">
        @csrf
        @method('PUT')

        <x-ui.card title="Detail kategori" description="Isi informasi dasar, tarif poin, dan panduan pemilahan.">
            @include('admin.categories.partials.form', ['category' => $category])
        </x-ui.card>

        <div class="mt-5 flex flex-wrap items-center justify-end gap-2">
            <a href="{{ route('admin.categories.index') }}" class="btn btn-ghost">Batal</a>
            <x-ui.button type="submit">Simpan perubahan</x-ui.button>
        </div>
    </form>
</x-app-layout>
