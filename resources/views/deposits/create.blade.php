@php
    $selectedItems = collect(old('item_ids', []))->map(fn ($id): string => (string) $id)->all();
    $selectedPartner = (string) old('partner_id', '');
    $selectedMethod = old('method', \App\Enums\DepositMethod::Dropoff->value);
    $scheduledAt = old('scheduled_at', $defaultScheduledAt);
@endphp

<x-app-layout>
    <x-slot name="title">Ajukan Setoran</x-slot>

    <x-ui.page-header
        title="Ajukan setoran"
        description="Pilih catatan sampah dan mitra tujuan. Mitra akan memverifikasi berat aktual sebelum poin masuk ke saldo."
    >
        <x-slot name="actions">
            <a href="{{ route('deposits.index') }}" class="btn btn-secondary">Kembali ke setoran</a>
        </x-slot>
    </x-ui.page-header>

    @if ($draftItems->isEmpty())
        <x-ui.empty-state
            title="Belum ada sampah yang bisa diajukan"
            description="Catat dulu sampah yang sudah kamu pilah, lalu kembali ke halaman ini untuk mengajukannya ke mitra."
        >
            <x-slot name="action">
                <x-ui.button href="{{ route('waste-items.create') }}">Catat sampah</x-ui.button>
            </x-slot>
        </x-ui.empty-state>
    @elseif ($partners->isEmpty())
        <x-ui.empty-state
            title="Belum ada mitra yang menerima kategori sampahmu"
            description="Lihat direktori mitra untuk menemukan bank sampah yang menerima kategori sampah yang kamu catat."
        >
            <x-slot name="action">
                <x-ui.button href="{{ route('partners.index') }}">Lihat direktori mitra</x-ui.button>
            </x-slot>
        </x-ui.empty-state>
    @else
        <form id="deposit-form" method="POST" action="{{ route('deposits.store') }}">
            @csrf

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">
                    <x-ui.card title="Tujuan setoran" description="Pilih mitra dan jadwal pengantaran atau penjemputan.">
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="partner_id" class="form-label">
                                    Mitra bank sampah <span class="text-rose-600" aria-hidden="true">*</span>
                                </label>
                                <select
                                    id="partner_id"
                                    name="partner_id"
                                    required
                                    class="form-input"
                                    data-partner-select
                                >
                                    <option value="" disabled {{ $selectedPartner === '' ? 'selected' : '' }}>Pilih mitra…</option>
                                    @foreach ($partners as $partner)
                                        <option
                                            value="{{ $partner->id }}"
                                            data-categories="{{ $partner->wasteCategories->pluck('id')->implode(',') }}"
                                            @selected($selectedPartner === (string) $partner->id)
                                        >
                                            {{ $partner->location_name }} — {{ $partner->address }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('partner_id')
                                    <p class="form-error">{{ $message }}</p>
                                @enderror
                                <p class="mt-1.5 text-xs text-ink-500">
                                    Mitra harus menerima semua kategori sampah yang kamu pilih. Kategori yang tidak diterima akan dinonaktifkan otomatis.
                                </p>
                            </div>

                            <fieldset class="sm:col-span-2">
                                <legend class="form-label">Metode setoran <span class="text-rose-600" aria-hidden="true">*</span></legend>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    @foreach (\App\Enums\DepositMethod::cases() as $method)
                                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-ink-200 bg-white p-4 transition hover:border-brand-300 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                                            <input
                                                type="radio"
                                                name="method"
                                                value="{{ $method->value }}"
                                                class="mt-0.5 text-brand-600 focus:ring-brand-500"
                                                @checked($selectedMethod === $method->value)
                                                required
                                            >
                                            <span>
                                                <span class="block text-sm font-semibold text-ink-900">{{ $method->label() }}</span>
                                                <span class="mt-0.5 block text-xs text-ink-500">
                                                    {{ $method === \App\Enums\DepositMethod::Pickup ? 'Mitra datang menjemput sesuai jadwal.' : 'Antar sendiri sampah ke lokasi mitra.' }}
                                                </span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('method')
                                    <p class="form-error">{{ $message }}</p>
                                @enderror
                            </fieldset>

                            <div class="sm:col-span-2">
                                <label for="scheduled_at" class="form-label">
                                    Jadwal {{ $selectedMethod === \App\Enums\DepositMethod::Pickup->value ? 'penjemputan' : 'pengantaran' }}
                                    <span class="text-rose-600" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="scheduled_at"
                                    name="scheduled_at"
                                    type="datetime-local"
                                    value="{{ $scheduledAt }}"
                                    min="{{ now()->format('Y-m-d\TH:i') }}"
                                    required
                                    class="form-input"
                                >
                                @error('scheduled_at')
                                    <p class="form-error">{{ $message }}</p>
                                @enderror
                                <p class="mt-1.5 text-xs text-ink-500">Pilih waktu dalam 30 hari ke depan sesuai jam operasional mitra.</p>
                            </div>
                        </div>
                    </x-ui.card>

                    <x-ui.card :padding="false">
                        <div class="card-header">
                            <div>
                                <h2 class="text-base font-semibold text-ink-900">Pilih catatan sampah</h2>
                                <p class="mt-0.5 text-sm text-ink-500">Hanya draf yang belum diajukan yang bisa dipilih.</p>
                            </div>
                            <button type="button" class="btn btn-secondary btn-sm" data-select-all>Pilih semua</button>
                        </div>

                        @error('item_ids')
                            <div class="border-b border-rose-200 bg-rose-50 px-5 py-3 text-sm text-rose-700">{{ $message }}</div>
                        @enderror

                        <ul class="divide-y divide-ink-200">
                            @foreach ($draftItems as $item)
                                <li class="px-5 py-4" data-item-row>
                                    <label class="flex cursor-pointer items-start gap-3">
                                        <input
                                            type="checkbox"
                                            name="item_ids[]"
                                            value="{{ $item->id }}"
                                            class="mt-1 rounded border-ink-300 text-brand-600 focus:ring-brand-500"
                                            data-item-checkbox
                                            data-category="{{ $item->waste_category_id }}"
                                            data-weight="{{ (float) $item->estimated_weight }}"
                                            data-points="{{ $item->estimatedPoints() }}"
                                            @checked(in_array((string) $item->id, $selectedItems, true))
                                        >

                                        <span class="min-w-0 flex-1">
                                            <span class="flex flex-wrap items-center gap-2">
                                                <x-ui.category-chip :category="$item->category" />
                                                <span class="text-sm font-semibold text-ink-900">
                                                    {{ number_format((float) $item->estimated_weight, 2, ',', '.') }} kg
                                                    <span class="font-normal text-ink-500">· {{ number_format($item->quantity, 0, ',', '.') }} item</span>
                                                </span>
                                            </span>
                                            <span class="mt-1 block truncate text-xs text-ink-500">
                                                {{ $item->notes !== null && $item->notes !== '' ? $item->notes : 'Tanpa catatan' }}
                                                · Dicatat {{ $item->created_at->translatedFormat('j M Y') }}
                                            </span>
                                            <span class="mt-1 hidden text-xs font-medium text-brand-700" data-category-warning>
                                                Kategori ini belum diterima mitra yang dipilih.
                                            </span>
                                        </span>

                                        <span class="shrink-0 text-right text-sm">
                                            <span class="block font-semibold text-ink-900">{{ number_format($item->estimatedPoints(), 0, ',', '.') }} poin</span>
                                            <span class="block text-xs text-ink-400">estimasi</span>
                                        </span>
                                    </label>

                                    @error('item_ids.'.$loop->index)
                                        <p class="form-error">{{ $message }}</p>
                                    @enderror
                                </li>
                            @endforeach
                        </ul>
                    </x-ui.card>
                </div>

                <aside class="space-y-6">
                    <x-ui.card title="Ringkasan setoran">
                        <dl class="space-y-3 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-ink-500">Catatan dipilih</dt>
                                <dd class="font-semibold text-ink-900" data-summary-count>0 catatan</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-ink-500">Estimasi berat</dt>
                                <dd class="font-semibold text-ink-900" data-summary-weight>0,00 kg</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-ink-500">Estimasi poin</dt>
                                <dd class="font-semibold text-ink-900" data-summary-points>0 poin</dd>
                            </div>
                        </dl>

                        <p class="mt-3 text-xs leading-relaxed text-ink-500">
                            Poin final dihitung dari berat aktual saat mitra memverifikasi. Tarif per kilogram dikunci saat setoran diajukan.
                        </p>

                        <x-ui.button type="submit" class="mt-4 w-full" data-deposit-submit>
                            Ajukan setoran
                        </x-ui.button>
                    </x-ui.card>

                    <x-ui.card title="Sebelum mengajukan">
                        <ul class="space-y-3 text-sm text-ink-600">
                            <li class="flex gap-2.5">
                                <x-ui.icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-600" />
                                Sampah sudah bersih, kering, dan dipilah sesuai kategori.
                            </li>
                            <li class="flex gap-2.5">
                                <x-ui.icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-600" />
                                Berat estimasi sudah diisi dengan wajar.
                            </li>
                            <li class="flex gap-2.5">
                                <x-ui.icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-600" />
                                Jadwal sesuai jam operasional mitra tujuan.
                            </li>
                        </ul>
                    </x-ui.card>
                </aside>
            </div>
        </form>

        @push('scripts')
            <script>
                (() => {
                    const form = document.getElementById('deposit-form');

                    if (!form || form.dataset.summaryReady === 'true') {
                        return;
                    }

                    form.dataset.summaryReady = 'true';

                    const partnerSelect = form.querySelector('[data-partner-select]');
                    const checkboxes = Array.from(form.querySelectorAll('[data-item-checkbox]'));
                    const selectAllButton = form.querySelector('[data-select-all]');
                    const submitButton = form.querySelector('[data-deposit-submit]');
                    const countOutput = document.querySelector('[data-summary-count]');
                    const weightOutput = document.querySelector('[data-summary-weight]');
                    const pointsOutput = document.querySelector('[data-summary-points]');

                    const wholeNumber = new Intl.NumberFormat('id-ID');
                    const decimalNumber = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

                    const acceptedCategoryIds = () => {
                        const option = partnerSelect?.selectedOptions?.[0];

                        return new Set((option?.dataset.categories ?? '').split(',').filter(Boolean));
                    };

                    const updateSummary = () => {
                        const selected = checkboxes.filter((checkbox) => checkbox.checked && !checkbox.disabled);
                        const weight = selected.reduce((total, checkbox) => total + Number.parseFloat(checkbox.dataset.weight ?? '0'), 0);
                        const points = selected.reduce((total, checkbox) => total + Number.parseInt(checkbox.dataset.points ?? '0', 10), 0);

                        if (countOutput) {
                            countOutput.textContent = wholeNumber.format(selected.length) + ' catatan';
                        }

                        if (weightOutput) {
                            weightOutput.textContent = decimalNumber.format(weight) + ' kg';
                        }

                        if (pointsOutput) {
                            pointsOutput.textContent = wholeNumber.format(points) + ' poin';
                        }

                        if (submitButton) {
                            submitButton.disabled = selected.length === 0;
                        }

                        if (selectAllButton) {
                            const available = checkboxes.filter((checkbox) => !checkbox.disabled);
                            selectAllButton.textContent = available.length > 0 && available.every((checkbox) => checkbox.checked)
                                ? 'Hapus pilihan'
                                : 'Pilih semua';
                        }
                    };

                    const applyPartnerFilter = () => {
                        const accepted = acceptedCategoryIds();
                        const partnerChosen = (partnerSelect?.value ?? '') !== '';

                        checkboxes.forEach((checkbox) => {
                            const blocked = partnerChosen && !accepted.has(checkbox.dataset.category ?? '');

                            checkbox.disabled = blocked;

                            if (blocked) {
                                checkbox.checked = false;
                            }

                            const row = checkbox.closest('[data-item-row]');
                            const warning = row?.querySelector('[data-category-warning]');

                            row?.classList.toggle('opacity-60', blocked);
                            warning?.classList.toggle('hidden', !blocked);
                        });

                        updateSummary();
                    };

                    partnerSelect?.addEventListener('change', applyPartnerFilter);

                    checkboxes.forEach((checkbox) => {
                        checkbox.addEventListener('change', updateSummary);
                    });

                    selectAllButton?.addEventListener('click', () => {
                        const available = checkboxes.filter((checkbox) => !checkbox.disabled);
                        const shouldCheck = available.some((checkbox) => !checkbox.checked);

                        available.forEach((checkbox) => {
                            checkbox.checked = shouldCheck;
                        });

                        updateSummary();
                    });

                    applyPartnerFilter();
                })();
            </script>
        @endpush
    @endif
</x-app-layout>
