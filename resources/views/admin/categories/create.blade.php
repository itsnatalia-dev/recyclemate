<x-app-layout>
    <x-slot name="title">Tambah Kategori</x-slot>

    <x-ui.page-header
        title="Tambah kategori"
        description="Kategori baru langsung tampil di katalog bila ditandai aktif."
    >
        <x-slot name="actions">
            <a href="{{ route('admin.categories.index') }}" class="btn btn-secondary">Kembali ke daftar</a>
        </x-slot>
    </x-ui.page-header>

    <form method="POST" action="{{ route('admin.categories.store') }}">
        @csrf

        <x-ui.card title="Detail kategori" description="Isi informasi dasar, tarif poin, dan panduan pemilahan.">
            @include('admin.categories.partials.form')
        </x-ui.card>

        <div class="mt-5 flex flex-wrap items-center justify-end gap-2">
            <a href="{{ route('admin.categories.index') }}" class="btn btn-ghost">Batal</a>
            <x-ui.button type="submit">Simpan kategori</x-ui.button>
        </div>
    </form>
</x-app-layout>
