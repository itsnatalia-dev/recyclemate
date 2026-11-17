<x-ui.card title="Ubah password" description="Gunakan password yang panjang dan tidak dipakai di layanan lain.">
    <form method="post" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        @method('put')

        <div>
            <label for="update_password_current_password" class="form-label">Password saat ini</label>
            <input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password" class="form-input">
            @error('current_password', 'updatePassword')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="update_password_password" class="form-label">Password baru</label>
            <input id="update_password_password" name="password" type="password" autocomplete="new-password" class="form-input">
            @error('password', 'updatePassword')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="update_password_password_confirmation" class="form-label">Ulangi password baru</label>
            <input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="form-input">
            @error('password_confirmation', 'updatePassword')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center gap-3">
            <x-ui.button type="submit">Perbarui password</x-ui.button>

            @if (session('status') === 'password-updated')
                <span class="text-sm font-medium text-emerald-600">Password diperbarui.</span>
            @endif
        </div>
    </form>
</x-ui.card>
