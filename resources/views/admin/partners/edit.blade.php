<x-app-layout>
    <x-slot name="title">Edit Mitra</x-slot>

    <x-ui.page-header
        title="Edit mitra"
        description="Perbarui lokasi, jam operasional, dan kategori {{ $partner->location_name }}."
    >
        <x-slot name="actions">
            <a href="{{ route('admin.partners.index') }}" class="btn btn-secondary">Kembali ke daftar</a>
        </x-slot>
    </x-ui.page-header>

    <div class="mb-5 grid gap-4 sm:grid-cols-2">
        <x-ui.stat label="Akun penanggung jawab" :value="$partner->user->name" :hint="$partner->user->email" />
        <x-ui.stat label="Setoran tercatat" :value="number_format($partner->deposits()->count(), 0, ',', '.')" hint="Tidak bisa dihapus bila sudah ada setoran" />
    </div>

    <form method="POST" action="{{ route('admin.partners.update', $partner) }}">
        @csrf
        @method('PUT')

        <x-ui.card title="Detail lokasi" description="Informasi ini tampil di direktori mitra publik.">
            @include('admin.partners.partials.form', ['partner' => $partner])
        </x-ui.card>

        <div class="mt-5 flex flex-wrap items-center justify-end gap-2">
            <a href="{{ route('admin.partners.index') }}" class="btn btn-ghost">Batal</a>
            <x-ui.button type="submit">Simpan perubahan</x-ui.button>
        </div>
    </form>
</x-app-layout>
