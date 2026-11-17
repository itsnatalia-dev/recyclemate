<x-ui.card title="Informasi profil" description="Data ini dipakai mitra untuk menghubungimu terkait setoran.">
    <form method="post" action="{{ route('profile.update') }}" class="space-y-5">
        @csrf
        @method('patch')

        <div>
            <label for="name" class="form-label">Nama lengkap</label>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autofocus autocomplete="name" class="form-input">
            @error('name')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="form-label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username" class="form-input">
            @error('email')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="phone" class="form-label">Nomor HP</label>
            <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" autocomplete="tel" class="form-input" placeholder="0812xxxxxxxx">
            @error('phone')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="address" class="form-label">Alamat</label>
            <textarea id="address" name="address" rows="3" class="form-input" placeholder="Alamat lengkap untuk penjemputan">{{ old('address', $user->address) }}</textarea>
            @error('address')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center gap-3">
            <x-ui.button type="submit">Simpan perubahan</x-ui.button>

            <span
                x-data="{ show: {{ session('status') === 'profile-updated' ? 'true' : 'false' }} }"
                x-show="show"
                x-transition
                x-init="setTimeout(() => show = false, 2500)"
                class="text-sm font-medium text-emerald-600"
            >Tersimpan.</span>
        </div>
    </form>
</x-ui.card>
