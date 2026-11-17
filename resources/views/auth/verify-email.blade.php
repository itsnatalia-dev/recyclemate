<x-guest-layout>
    <x-slot name="title">Verifikasi Email</x-slot>

    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-ink-900">Verifikasi email</h1>
        <p class="mt-1 text-sm text-ink-500">
            Terima kasih sudah mendaftar. Klik tautan yang kami kirim ke emailmu untuk memverifikasi akun.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <x-ui.alert type="success" class="mb-4">
            Tautan verifikasi baru sudah dikirim ke email yang kamu daftarkan.
        </x-ui.alert>
    @endif

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-ui.button type="submit" variant="secondary">Kirim ulang email verifikasi</x-ui.button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-sm font-medium text-ink-500 hover:text-ink-700">Keluar</button>
        </form>
    </div>
</x-guest-layout>
