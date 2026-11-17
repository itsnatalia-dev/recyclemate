<x-guest-layout>
    <x-slot name="title">Lupa Password</x-slot>

    <div class="mb-8">
        <h1 class="text-2xl font-bold tracking-tight text-ink-900">Lupa password?</h1>
        <p class="mt-1 text-sm text-ink-500">
            Masukkan email akunmu. Kami akan mengirim tautan untuk membuat password baru.
        </p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="form-label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="form-input" placeholder="nama@email.com">
            @error('email')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <x-ui.button type="submit" class="w-full">Kirim tautan reset</x-ui.button>

        <p class="text-center text-sm text-ink-500">
            <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:underline">Kembali ke halaman masuk</a>
        </p>
    </form>
</x-guest-layout>
