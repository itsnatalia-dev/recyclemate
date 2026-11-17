<div x-data="{ confirmOpen: false }" class="card border-rose-200">
    <div class="card-body">
        <h3 class="text-base font-semibold text-ink-900">Hapus akun</h3>
        <p class="mt-1 text-sm text-ink-500">
            Menghapus akun akan menghapus data profil, catatan sampah, dan riwayat setoranmu. Tindakan ini tidak dapat dibatalkan.
        </p>

        <x-ui.button variant="danger" class="mt-4" @click="confirmOpen = true">Hapus akun</x-ui.button>
    </div>

    <div x-cloak x-show="confirmOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-ink-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="delete-account-title">
        <div @click.outside="confirmOpen = false" class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
            <h3 id="delete-account-title" class="text-lg font-semibold text-ink-900">Yakin ingin menghapus akun?</h3>
            <p class="mt-1 text-sm text-ink-500">
                Masukkan password untuk konfirmasi. Setelah dihapus, data tidak bisa dikembalikan.
            </p>

            <form method="post" action="{{ route('profile.destroy') }}" class="mt-5 space-y-4">
                @csrf
                @method('delete')

                <div>
                    <label for="delete_password" class="form-label">Password</label>
                    <input id="delete_password" name="password" type="password" class="form-input" autocomplete="current-password">
                    @error('password', 'userDeletion')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-2">
                    <x-ui.button variant="secondary" @click="confirmOpen = false">Batal</x-ui.button>
                    <x-ui.button type="submit" variant="danger">Hapus akun</x-ui.button>
                </div>
            </form>
        </div>
    </div>
</div>
