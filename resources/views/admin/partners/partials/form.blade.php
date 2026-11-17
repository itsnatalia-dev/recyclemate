@php
    $partner = $partner ?? null;
    $hours = old('operating_hours', $partner?->operating_hours ?? []);
    $selectedCategories = collect(old('category_ids', $partner?->wasteCategories->pluck('id')->all() ?? []))
        ->map(fn ($id): string => (string) $id)
        ->all();
    $activeValue = old('is_active', $partner?->is_active ?? true);
    $isActive = in_array($activeValue, [true, 1, '1'], true);
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    @isset($partnerUsers)
        <div class="sm:col-span-2">
            <label for="user_id" class="form-label">
                Akun mitra <span class="text-rose-600" aria-hidden="true">*</span>
            </label>
            <select id="user_id" name="user_id" required class="form-input">
                <option value="" disabled {{ old('user_id') ? '' : 'selected' }}>Pilih akun mitra…</option>
                @foreach ($partnerUsers as $partnerUser)
                    <option value="{{ $partnerUser->id }}" @selected((string) old('user_id') === (string) $partnerUser->id)>
                        {{ $partnerUser->name }} — {{ $partnerUser->email }}
                    </option>
                @endforeach
            </select>
            @error('user_id')
                <p class="form-error">{{ $message }}</p>
            @enderror
            <p class="mt-1.5 text-xs text-ink-500">
                Hanya akun berperan mitra yang belum terhubung ke lokasi lain yang muncul di sini.
            </p>
        </div>
    @endisset

    <div>
        <label for="location_name" class="form-label">
            Nama lokasi <span class="text-rose-600" aria-hidden="true">*</span>
        </label>
        <input
            id="location_name"
            name="location_name"
            type="text"
            value="{{ old('location_name', $partner?->location_name) }}"
            required
            maxlength="120"
            class="form-input"
            placeholder="Bank Sampah RecycleMate"
        >
        @error('location_name')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="is_active" class="form-label">Status</label>
        <select id="is_active" name="is_active" class="form-input">
            <option value="1" @selected($isActive)>Aktif — tampil di direktori</option>
            <option value="0" @selected(! $isActive)>Nonaktif — disembunyikan</option>
        </select>
        @error('is_active')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="address" class="form-label">
            Alamat <span class="text-rose-600" aria-hidden="true">*</span>
        </label>
        <textarea
            id="address"
            name="address"
            rows="2"
            maxlength="500"
            required
            class="form-input"
            placeholder="Jl. Hijau No. 10, Jakarta Selatan"
        >{{ old('address', $partner?->address) }}</textarea>
        @error('address')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="latitude" class="form-label">Latitude</label>
        <input
            id="latitude"
            name="latitude"
            type="number"
            step="0.0000001"
            min="-90"
            max="90"
            value="{{ old('latitude', $partner?->latitude) }}"
            class="form-input"
            placeholder="-6.2615000"
        >
        @error('latitude')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="longitude" class="form-label">Longitude</label>
        <input
            id="longitude"
            name="longitude"
            type="number"
            step="0.0000001"
            min="-180"
            max="180"
            value="{{ old('longitude', $partner?->longitude) }}"
            class="form-input"
            placeholder="106.8106000"
        >
        @error('longitude')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <p class="form-label">Kategori sampah yang diterima <span class="text-rose-600" aria-hidden="true">*</span></p>
        <div class="grid gap-2 rounded-xl border border-ink-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($categories as $category)
                <label class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2 py-1.5 text-sm text-ink-700 transition hover:bg-ink-50">
                    <input
                        type="checkbox"
                        name="category_ids[]"
                        value="{{ $category->id }}"
                        class="rounded border-ink-300 text-brand-600 focus:ring-brand-500"
                        @checked(in_array((string) $category->id, $selectedCategories, true))
                    >
                    <span class="truncate">{{ $category->name }}</span>
                    @unless ($category->is_active)
                        <span class="badge badge-neutral">Nonaktif</span>
                    @endunless
                </label>
            @empty
                <p class="text-sm text-ink-500">Belum ada kategori sampah. Tambahkan kategori terlebih dahulu.</p>
            @endforelse
        </div>
        @error('category_ids')
            <p class="form-error">{{ $message }}</p>
        @enderror
        @error('category_ids.*')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <p class="form-label">Jam operasional</p>
        <div class="grid gap-3 rounded-xl border border-ink-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($days as $key => $label)
                <div>
                    <label for="hours-{{ $key }}" class="mb-1 block text-xs font-medium text-ink-600">{{ $label }}</label>
                    <input
                        id="hours-{{ $key }}"
                        name="operating_hours[{{ $key }}]"
                        type="text"
                        value="{{ $hours[$key] ?? '' }}"
                        maxlength="20"
                        class="form-input"
                        placeholder="08:00-16:00"
                    >
                </div>
            @endforeach
        </div>
        @error('operating_hours.*')
            <p class="form-error">{{ $message }}</p>
        @enderror
        <p class="mt-1.5 text-xs text-ink-500">Kosongkan hari yang tutup. Format 24 jam, contoh 08:00-16:00.</p>
    </div>
</div>
