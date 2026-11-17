@php
    $reward = $reward ?? null;
    $activeValue = old('is_active', $reward?->is_active ?? true);
    $isActive = in_array($activeValue, [true, 1, '1'], true);
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="name" class="form-label">
            Nama reward <span class="text-rose-600" aria-hidden="true">*</span>
        </label>
        <input
            id="name"
            name="name"
            type="text"
            value="{{ old('name', $reward?->name) }}"
            required
            maxlength="120"
            class="form-input"
            placeholder="Voucher Belanja Rp 25.000"
        >
        @error('name')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="points_cost" class="form-label">
            Biaya poin <span class="text-rose-600" aria-hidden="true">*</span>
        </label>
        <input
            id="points_cost"
            name="points_cost"
            type="number"
            min="1"
            max="10000000"
            step="1"
            value="{{ old('points_cost', $reward?->points_cost) }}"
            required
            class="form-input"
        >
        @error('points_cost')
            <p class="form-error">{{ $message }}</p>
        @enderror
        <p class="mt-1.5 text-xs text-ink-500">Jumlah poin yang dipotong saat reward ditukar.</p>
    </div>

    <div>
        <label for="stock" class="form-label">
            Stok <span class="text-rose-600" aria-hidden="true">*</span>
        </label>
        <input
            id="stock"
            name="stock"
            type="number"
            min="0"
            max="1000000"
            step="1"
            value="{{ old('stock', $reward?->stock ?? 0) }}"
            required
            class="form-input"
        >
        @error('stock')
            <p class="form-error">{{ $message }}</p>
        @enderror
        <p class="mt-1.5 text-xs text-ink-500">Stok 0 membuat reward tidak bisa ditukar.</p>
    </div>

    <div class="sm:col-span-2">
        <label for="is_active" class="form-label">Status</label>
        <select id="is_active" name="is_active" class="form-input">
            <option value="1" @selected($isActive)>Aktif — tampil di katalog</option>
            <option value="0" @selected(! $isActive)>Nonaktif — disembunyikan</option>
        </select>
        @error('is_active')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="description" class="form-label">Deskripsi</label>
        <textarea
            id="description"
            name="description"
            rows="4"
            maxlength="2000"
            class="form-input"
            placeholder="Jelaskan isi reward, syarat penukaran, atau masa berlaku."
        >{{ old('description', $reward?->description) }}</textarea>
        @error('description')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>
</div>
