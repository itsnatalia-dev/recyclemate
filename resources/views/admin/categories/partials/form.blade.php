@php
    $category = $category ?? null;
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="name" class="form-label">
            Nama kategori <span class="text-rose-600" aria-hidden="true">*</span>
        </label>
        <input
            id="name"
            name="name"
            type="text"
            value="{{ old('name', $category?->name) }}"
            required
            maxlength="80"
            class="form-input"
            placeholder="Contoh: Plastik"
        >
        @error('name')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="slug" class="form-label">Slug</label>
        <input
            id="slug"
            name="slug"
            type="text"
            value="{{ old('slug', $category?->slug) }}"
            maxlength="80"
            class="form-input"
            placeholder="otomatis-dari-nama"
        >
        @error('slug')
            <p class="form-error">{{ $message }}</p>
        @enderror
        <p class="mt-1.5 text-xs text-ink-500">Kosongkan untuk dibuat otomatis dari nama kategori.</p>
    </div>

    <div>
        <label for="points_per_kg" class="form-label">
            Poin per kilogram <span class="text-rose-600" aria-hidden="true">*</span>
        </label>
        <input
            id="points_per_kg"
            name="points_per_kg"
            type="number"
            min="0"
            max="100000"
            step="1"
            value="{{ old('points_per_kg', $category?->points_per_kg ?? 0) }}"
            required
            class="form-input"
        >
        @error('points_per_kg')
            <p class="form-error">{{ $message }}</p>
        @enderror
        <p class="mt-1.5 text-xs text-ink-500">Isi 0 untuk kategori yang tidak menghasilkan poin.</p>
    </div>

    <div>
        <label for="color" class="form-label">Warna kategori</label>
        <div class="flex items-center gap-3">
            <input
                id="color"
                name="color"
                type="color"
                value="{{ old('color', $category?->color ?? '#10b981') }}"
                class="h-11 w-16 cursor-pointer rounded-lg border border-ink-300 bg-white p-1"
            >
            <span class="text-xs text-ink-500">Dipakai untuk chip kategori di halaman publik.</span>
        </div>
        @error('color')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="icon" class="form-label">Ikon</label>
        <input
            id="icon"
            name="icon"
            type="text"
            value="{{ old('icon', $category?->icon) }}"
            maxlength="40"
            class="form-input"
            placeholder="bottle"
        >
        @error('icon')
            <p class="form-error">{{ $message }}</p>
        @enderror
        <p class="mt-1.5 text-xs text-ink-500">Nama ikon internal, misalnya bottle, paper, atau glass.</p>
    </div>

    <div class="sm:col-span-2">
        <label for="description" class="form-label">Deskripsi</label>
        <textarea
            id="description"
            name="description"
            rows="3"
            maxlength="2000"
            class="form-input"
            placeholder="Ringkasan singkat kategori sampah ini."
        >{{ old('description', $category?->description) }}</textarea>
        @error('description')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="examples" class="form-label">Contoh barang</label>
        <textarea
            id="examples"
            name="examples"
            rows="3"
            maxlength="2000"
            class="form-input"
            placeholder="Botol air mineral, gelas plastik, jerigen…"
        >{{ old('examples', $category?->examples) }}</textarea>
        @error('examples')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="sorting_guide" class="form-label">Panduan memilah</label>
        <textarea
            id="sorting_guide"
            name="sorting_guide"
            rows="4"
            maxlength="5000"
            class="form-input"
            placeholder="Langkah memilah sampah kategori ini."
        >{{ old('sorting_guide', $category?->sorting_guide) }}</textarea>
        @error('sorting_guide')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="cleaning_guide" class="form-label">Panduan membersihkan</label>
        <textarea
            id="cleaning_guide"
            name="cleaning_guide"
            rows="4"
            maxlength="5000"
            class="form-input"
            placeholder="Langkah membersihkan sebelum disetorkan."
        >{{ old('cleaning_guide', $category?->cleaning_guide) }}</textarea>
        @error('cleaning_guide')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="mt-6 grid gap-3 sm:grid-cols-2">
    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-ink-200 bg-white p-4 transition hover:border-brand-300">
        <input type="hidden" name="is_active" value="0">
        <input
            type="checkbox"
            name="is_active"
            value="1"
            class="mt-0.5 rounded border-ink-300 text-brand-600 focus:ring-brand-500"
            @checked((bool) old('is_active', $category?->is_active ?? true))
        >
        <span>
            <span class="block text-sm font-semibold text-ink-900">Aktif</span>
            <span class="mt-0.5 block text-xs text-ink-500">Kategori tampil di katalog publik dan bisa dipilih warga.</span>
        </span>
    </label>

    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-ink-200 bg-white p-4 transition hover:border-brand-300">
        <input type="hidden" name="is_recyclable" value="0">
        <input
            type="checkbox"
            name="is_recyclable"
            value="1"
            class="mt-0.5 rounded border-ink-300 text-brand-600 focus:ring-brand-500"
            @checked((bool) old('is_recyclable', $category?->is_recyclable ?? true))
        >
        <span>
            <span class="block text-sm font-semibold text-ink-900">Dapat didaur ulang</span>
            <span class="mt-0.5 block text-xs text-ink-500">Tampil sebagai kategori daur ulang berpoin di beranda.</span>
        </span>
    </label>
</div>
