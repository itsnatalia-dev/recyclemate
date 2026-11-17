<x-app-layout>
    <x-slot name="title">Buat Akun</x-slot>

    <x-ui.page-header
        title="Buat akun"
        description="Tambahkan akun warga, mitra, atau admin baru. Kata sandi bisa dibagikan ke pemilik akun."
    >
        <x-slot name="actions">
            <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Kembali ke daftar</a>
        </x-slot>
    </x-ui.page-header>

    <form method="POST" action="{{ route('admin.users.store') }}">
        @csrf

        <x-ui.card title="Informasi akun" description="Email dan nomor HP harus unik untuk setiap akun.">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="name" class="form-label">
                        Nama lengkap <span class="text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        required
                        maxlength="100"
                        class="form-input"
                    >
                    @error('name')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="role" class="form-label">
                        Peran <span class="text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <select id="role" name="role" required class="form-input">
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected(old('role', \App\Enums\UserRole::User->value) === $role->value)>
                                {{ $role->label() }}
                            </option>
                        @endforeach
                    </select>
                    @error('role')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                    <p class="mt-1.5 text-xs text-ink-500">
                        Akun mitra perlu dihubungkan ke lokasi lewat menu Mitra setelah dibuat.
                    </p>
                </div>

                <div>
                    <label for="email" class="form-label">
                        Email <span class="text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        maxlength="255"
                        class="form-input"
                        autocomplete="off"
                    >
                    @error('email')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="phone" class="form-label">Nomor HP</label>
                    <input
                        id="phone"
                        name="phone"
                        type="tel"
                        value="{{ old('phone') }}"
                        maxlength="20"
                        class="form-input"
                        placeholder="0812xxxxxxx"
                    >
                    @error('phone')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="address" class="form-label">Alamat</label>
                    <textarea
                        id="address"
                        name="address"
                        rows="2"
                        maxlength="500"
                        class="form-input"
                    >{{ old('address') }}</textarea>
                    @error('address')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </x-ui.card>

        <x-ui.card class="mt-6" title="Kata sandi" description="Minimal 8 karakter. Gunakan kombinasi huruf dan angka.">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="password" class="form-label">
                        Kata sandi <span class="text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        class="form-input"
                        autocomplete="new-password"
                    >
                    @error('password')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="form-label">
                        Ulangi kata sandi <span class="text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        required
                        class="form-input"
                        autocomplete="new-password"
                    >
                </div>
            </div>
        </x-ui.card>

        <div class="mt-5 flex flex-wrap items-center justify-end gap-2">
            <a href="{{ route('admin.users.index') }}" class="btn btn-ghost">Batal</a>
            <x-ui.button type="submit">Buat akun</x-ui.button>
        </div>
    </form>
</x-app-layout>
