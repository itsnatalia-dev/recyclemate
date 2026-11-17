<x-guest-layout>
    <x-slot name="title">Konfirmasi Password</x-slot>

    <div class="mb-8">
        <h1 class="text-2xl font-bold tracking-tight text-ink-900">Konfirmasi password</h1>
        <p class="mt-1 text-sm text-ink-500">
            Ini area yang aman. Masukkan passwordmu untuk melanjutkan.
        </p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf

        <div>
            <label for="password" class="form-label">Password</label>
            <input id="password" name="password" type="password" required autofocus autocomplete="current-password" class="form-input">
            @error('password')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <x-ui.button type="submit" class="w-full">Konfirmasi</x-ui.button>
    </form>
</x-guest-layout>
