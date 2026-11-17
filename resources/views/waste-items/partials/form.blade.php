@php
    $item = $wasteItem ?? null;
    $selectedCategoryId = old('waste_category_id', $item?->waste_category_id);
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="waste_category_id" class="form-label">Kategori sampah <span class="text-rose-600" aria-hidden="true">*</span></label>
        <select id="waste_category_id" name="waste_category_id" required class="form-input" data-category-select>
            <option value="" disabled {{ $selectedCategoryId ? '' : 'selected' }}>Pilih kategori sampah…</option>
            @foreach ($categories as $category)
                <option
                    value="{{ $category->id }}"
                    data-name="{{ $category->name }}"
                    data-points="{{ $category->points_per_kg }}"
                    @selected((string) $selectedCategoryId === (string) $category->id)
                >
                    {{ $category->name }} — {{ number_format($category->points_per_kg, 0, ',', '.') }} poin/kg
                </option>
            @endforeach
        </select>
        @error('waste_category_id')
            <p class="form-error">{{ $message }}</p>
        @enderror
        <p class="mt-1.5 text-xs text-ink-500">Hanya kategori yang menerima poin setoran yang bisa dipilih.</p>
    </div>

    <div>
        <label for="estimated_weight" class="form-label">Estimasi berat (kg) <span class="text-rose-600" aria-hidden="true">*</span></label>
        <input
            id="estimated_weight"
            name="estimated_weight"
            type="number"
            step="0.01"
            min="0.01"
            max="9999.99"
            inputmode="decimal"
            value="{{ old('estimated_weight', $item?->estimated_weight) }}"
            required
            class="form-input"
            placeholder="Contoh: 2.5"
            data-weight-input
        >
        @error('estimated_weight')
            <p class="form-error">{{ $message }}</p>
        @enderror
        <p class="mt-1.5 text-xs text-ink-500">Berat aktual ditentukan mitra saat verifikasi.</p>
    </div>

    <div>
        <label for="quantity" class="form-label">Jumlah item <span class="text-rose-600" aria-hidden="true">*</span></label>
        <input
            id="quantity"
            name="quantity"
            type="number"
            min="1"
            max="10000"
            step="1"
            inputmode="numeric"
            value="{{ old('quantity', $item?->quantity ?? 1) }}"
            required
            class="form-input"
            data-quantity-input
        >
        @error('quantity')
            <p class="form-error">{{ $message }}</p>
        @enderror
        <p class="mt-1.5 text-xs text-ink-500">Jumlah potong, botol, atau kemasan yang kamu catat.</p>
    </div>

    <div class="sm:col-span-2">
        <label for="notes" class="form-label">Catatan <span class="font-normal text-ink-400">(opsional)</span></label>
        <textarea
            id="notes"
            name="notes"
            rows="3"
            maxlength="1000"
            class="form-input"
            placeholder="Contoh: botol sudah dibersihkan, tutup dipisahkan."
        >{{ old('notes', $item?->notes) }}</textarea>
        @error('notes')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="photo" class="form-label">Foto sampah <span class="font-normal text-ink-400">(opsional)</span></label>
        <input
            id="photo"
            name="photo"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            class="form-input file:mr-3 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100"
            data-photo-input
        >
        @error('photo')
            <p class="form-error">{{ $message }}</p>
        @enderror
        <p class="mt-1.5 text-xs text-ink-500">JPG, PNG, atau WEBP. Maksimal 4 MB. Foto membantu mitra mengenali jenis sampah.</p>

        <div class="mt-3 flex items-center gap-4 {{ $item?->photo_path ? '' : 'hidden' }}" data-photo-preview-wrapper>
            <img
                src="{{ $item?->photo_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($item->photo_path) : '' }}"
                alt="Pratinjau foto sampah"
                class="h-24 w-24 rounded-xl border border-ink-200 object-cover"
                data-photo-preview
            >
            <p class="text-xs text-ink-500" data-photo-caption>
                @if ($item?->photo_path)
                    Foto saat ini. Unggah foto baru untuk menggantinya.
                @else
                    Pratinjau foto yang akan diunggah.
                @endif
            </p>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        (() => {
            const form = document.getElementById('waste-item-form');

            if (!form || form.dataset.estimateReady === 'true') {
                return;
            }

            form.dataset.estimateReady = 'true';

            const categorySelect = form.querySelector('[data-category-select]');
            const weightInput = form.querySelector('[data-weight-input]');
            const quantityInput = form.querySelector('[data-quantity-input]');
            const photoInput = form.querySelector('[data-photo-input]');
            const photoWrapper = document.querySelector('[data-photo-preview-wrapper]');
            const photoPreview = document.querySelector('[data-photo-preview]');
            const photoCaption = document.querySelector('[data-photo-caption]');

            const pointsOutput = document.querySelector('[data-estimated-points]');
            const rateOutput = document.querySelector('[data-summary-rate]');
            const summaryCategory = document.querySelector('[data-summary-category]');
            const summaryWeight = document.querySelector('[data-summary-weight]');
            const summaryQuantity = document.querySelector('[data-summary-quantity]');

            const wholeNumber = new Intl.NumberFormat('id-ID');
            const decimalNumber = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });

            const updateEstimate = () => {
                const option = categorySelect?.selectedOptions?.[0];
                const rate = Number.parseFloat(option?.dataset.points ?? '0') || 0;
                const weight = Number.parseFloat(String(weightInput?.value ?? '').replace(',', '.')) || 0;
                const quantity = Number.parseInt(quantityInput?.value ?? '0', 10) || 0;

                if (pointsOutput) {
                    pointsOutput.textContent = wholeNumber.format(Math.round(weight * rate)) + ' poin';
                }

                if (rateOutput) {
                    rateOutput.textContent = rate > 0 ? wholeNumber.format(rate) + ' poin/kg' : 'Tanpa poin';
                }

                if (summaryCategory) {
                    summaryCategory.textContent = option?.dataset.name ?? 'Belum dipilih';
                }

                if (summaryWeight) {
                    summaryWeight.textContent = decimalNumber.format(weight) + ' kg';
                }

                if (summaryQuantity) {
                    summaryQuantity.textContent = wholeNumber.format(quantity) + ' item';
                }
            };

            categorySelect?.addEventListener('change', updateEstimate);
            weightInput?.addEventListener('input', updateEstimate);
            quantityInput?.addEventListener('input', updateEstimate);

            photoInput?.addEventListener('change', () => {
                const file = photoInput.files?.[0];

                if (!file || !photoWrapper || !photoPreview) {
                    return;
                }

                photoPreview.src = URL.createObjectURL(file);
                photoWrapper.classList.remove('hidden');

                if (photoCaption) {
                    photoCaption.textContent = 'Pratinjau foto yang akan diunggah.';
                }
            });

            updateEstimate();
        })();
    </script>
@endpush
