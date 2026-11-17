<x-app-layout>
    <x-slot name="title">Edit Reward</x-slot>

    <x-ui.page-header
        title="Edit reward"
        description="Perbarui biaya poin, stok, atau status {{ $reward->name }}."
    >
        <x-slot name="actions">
            <a href="{{ route('admin.rewards.index') }}" class="btn btn-secondary">Kembali ke daftar</a>
        </x-slot>
    </x-ui.page-header>

    <div class="mb-5 grid gap-4 sm:grid-cols-2">
        <x-ui.stat label="Sudah ditukar" :value="number_format($reward->redemptions_count, 0, ',', '.')" hint="Reward dengan riwayat penukaran tidak bisa dihapus" />
        <x-ui.stat label="Status" :value="$reward->is_active ? 'Aktif' : 'Nonaktif'" hint="Reward nonaktif disembunyikan dari katalog" />
    </div>

    <form method="POST" action="{{ route('admin.rewards.update', $reward) }}">
        @csrf
        @method('PUT')

        <x-ui.card title="Detail reward" description="Tentukan biaya poin dan stok yang tersedia.">
            @include('admin.rewards.partials.form', ['reward' => $reward])
        </x-ui.card>

        <div class="mt-5 flex flex-wrap items-center justify-end gap-2">
            <a href="{{ route('admin.rewards.index') }}" class="btn btn-ghost">Batal</a>
            <x-ui.button type="submit">Simpan perubahan</x-ui.button>
        </div>
    </form>
</x-app-layout>
