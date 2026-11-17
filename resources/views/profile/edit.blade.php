<x-app-layout>
    <x-slot name="title">Profil & Keamanan</x-slot>

    <x-ui.page-header
        title="Profil & Keamanan"
        description="Kelola data akun, kontak, dan password yang kamu gunakan di RecycleMate."
    />

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @include('profile.partials.update-profile-information-form')
            @include('profile.partials.update-password-form')
        </div>

        <div>
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</x-app-layout>
