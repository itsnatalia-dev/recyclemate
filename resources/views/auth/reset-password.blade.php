<x-guest-layout>
    <x-slot name="title">Reset Password</x-slot>

    <div class="mb-8">
        <h1 class="text-2xl font-bold tracking-tight text-ink-900">Buat password baru</h1>
        <p class="mt-1 text-sm text-ink-500">Masukkan password baru untuk akunmu.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <label for="email" class="form-label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username" class="form-input">
            @error('email')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="form-label">Password baru</label>
            <input id="password" name="password" type="password" required autocomplete="new-password" class="form-input">
            @error('password')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="form-label">Ulangi password baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="form-input">
            @error('password_confirmation')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <x-ui.button type="submit" class="w-full">Simpan password baru</x-ui.button>
    </form>
</x-guest-layout>
