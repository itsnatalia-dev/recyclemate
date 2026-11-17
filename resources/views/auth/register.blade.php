<x-guest-layout>
    <x-slot name="title">Daftar</x-slot>

    <div class="mb-8">
        <h1 class="text-2xl font-bold tracking-tight text-ink-900">Buat akun warga</h1>
        <p class="mt-1 text-sm text-ink-500">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-semibold text-brand-700 underline-offset-2 hover:underline">Masuk</a>
        </p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        <div>
            <label for="name" class="form-label">Nama lengkap</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name" class="form-input" placeholder="Nama kamu">
            @error('name')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="form-label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" class="form-input" placeholder="nama@email.com">
            @error('email')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="phone" class="form-label">Nomor HP</label>
            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required autocomplete="tel" class="form-input" placeholder="0812xxxxxxxx" inputmode="tel">
            @error('phone')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="address" class="form-label">Alamat <span class="font-normal text-ink-400">(opsional)</span></label>
            <textarea id="address" name="address" rows="2" class="form-input" placeholder="Alamat untuk penjemputan">{{ old('address') }}</textarea>
            @error('address')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="form-label">Password</label>
            <input id="password" name="password" type="password" required autocomplete="new-password" class="form-input" placeholder="Minimal 8 karakter">
            @error('password')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="form-label">Ulangi password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="form-input" placeholder="Ulangi password">
            @error('password_confirmation')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <x-ui.button type="submit" class="w-full">Daftar</x-ui.button>

        <p class="text-xs leading-relaxed text-ink-400">
            Dengan mendaftar, kamu setuju data alamat dan kontak hanya dibagikan kepada mitra yang relevan untuk keperluan setoran.
        </p>
    </form>
</x-guest-layout>
