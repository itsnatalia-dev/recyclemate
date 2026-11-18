<x-guest-layout>
    <x-slot name="title">Masuk</x-slot>

    <div class="mb-8">
        <h1 class="text-2xl font-bold tracking-tight text-ink-900">Masuk ke RecycleMate</h1>
        <p class="mt-1 text-sm text-ink-500">
            Belum punya akun?
            <a href="{{ route('register') }}" class="font-semibold text-brand-700 underline-offset-2 hover:underline">Daftar gratis</a>
        </p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    @if ($errors->has('credentials'))
        <x-ui.alert type="danger" class="mb-5">{{ $errors->first('credentials') }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="form-label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="form-input" placeholder="nama@email.com">
            @error('email')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <div class="flex items-center justify-between">
                <label for="password" class="form-label">Password</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-xs font-medium text-brand-700 hover:underline">Lupa password?</a>
                @endif
            </div>
            <input id="password" name="password" type="password" required autocomplete="current-password" class="form-input" placeholder="••••••••">
            @error('password')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <label for="remember_me" class="flex items-center gap-2 text-sm text-ink-600">
            <input id="remember_me" type="checkbox" name="remember" class="rounded border-ink-300 text-brand-600 focus:ring-brand-500">
            Ingat saya
        </label>

        <x-ui.button type="submit" class="w-full">Masuk</x-ui.button>
    </form>
</x-guest-layout>
