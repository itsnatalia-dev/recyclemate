<x-app-layout>
    <x-slot name="title">Tambah Reward</x-slot>

    <x-ui.page-header
        title="Tambah reward"
        description="Reward aktif akan tampil di katalog penukaran poin warga."
    >
        <x-slot name="actions">
            <a href="{{ route('admin.rewards.index') }}" class="btn btn-secondary">Kembali ke daftar</a>
        </x-slot>
    </x-ui.page-header>

    <form method="POST" action="{{ route('admin.rewards.store') }}">
        @csrf

        <x-ui.card title="Detail reward" description="Tentukan biaya poin dan stok yang tersedia.">
            @include('admin.rewards.partials.form')
        </x-ui.card>

        <div class="mt-5 flex flex-wrap items-center justify-end gap-2">
            <a href="{{ route('admin.rewards.index') }}" class="btn btn-ghost">Batal</a>
            <x-ui.button type="submit">Simpan reward</x-ui.button>
        </div>
    </form>
</x-app-layout>
