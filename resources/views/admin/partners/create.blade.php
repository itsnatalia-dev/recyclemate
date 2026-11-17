<x-app-layout>
    <x-slot name="title">Tambah Mitra</x-slot>

    <x-ui.page-header
        title="Tambah mitra"
        description="Hubungkan akun mitra ke lokasi bank sampah dan tentukan kategori yang diterima."
    >
        <x-slot name="actions">
            <a href="{{ route('admin.partners.index') }}" class="btn btn-secondary">Kembali ke daftar</a>
        </x-slot>
    </x-ui.page-header>

    @if ($partnerUsers->isEmpty())
        <x-ui.alert type="warning" class="mb-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p>
                    Belum ada akun berperan mitra yang bisa dihubungkan. Buat akun baru dengan peran <strong>Mitra</strong> terlebih dahulu.
                </p>
                <x-ui.button href="{{ route('admin.users.create') }}" variant="secondary" size="sm">Buat akun mitra</x-ui.button>
            </div>
        </x-ui.alert>
    @endif

    <form method="POST" action="{{ route('admin.partners.store') }}">
        @csrf

        <x-ui.card title="Detail lokasi" description="Informasi ini tampil di direktori mitra publik.">
            @include('admin.partners.partials.form')
        </x-ui.card>

        <div class="mt-5 flex flex-wrap items-center justify-end gap-2">
            <a href="{{ route('admin.partners.index') }}" class="btn btn-ghost">Batal</a>
            <x-ui.button type="submit" :disabled="$partnerUsers->isEmpty()">Simpan mitra</x-ui.button>
        </div>
    </form>
</x-app-layout>
