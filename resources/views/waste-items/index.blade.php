<x-app-layout>
    <x-slot name="title">Sampah Saya</x-slot>

    <x-ui.page-header
        title="Sampah saya"
        description="Catatan sampah yang sudah kamu pilah dan siap diajukan ke mitra."
    >
        <x-slot name="actions">
            @if ($draftCount > 0)
                <x-ui.button href="{{ route('deposits.create') }}" variant="secondary">Ajukan setoran</x-ui.button>
            @endif

            <x-ui.button href="{{ route('waste-items.create') }}">
                <x-ui.icon name="plus" class="h-4 w-4" />
                Catat sampah
            </x-ui.button>
        </x-slot>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-ui.stat
            label="Draf catatan"
            :value="number_format($draftCount, 0, ',', '.')"
            hint="Belum diajukan ke mitra"
        />
        <x-ui.stat
            label="Estimasi berat"
            :value="number_format($totalEstimatedWeight, 2, ',', '.').' kg'"
            hint="Dari seluruh draf"
        />
        <x-ui.stat
            label="Estimasi poin"
            :value="number_format($totalEstimatedPoints, 0, ',', '.').' poin'"
            hint="Poin aktual mengikuti berat verifikasi"
        />
    </div>

    <x-ui.alert type="{{ $draftCount > 0 ? 'success' : 'info' }}" class="mt-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p>
                @if ($draftCount > 0)
                    <span class="font-semibold">{{ number_format($draftCount, 0, ',', '.') }} draf catatan sampah</span>
                    siap diajukan ke mitra. Tarif poin dikunci saat setoran diajukan.
                @else
                    Catatan sampah bisa diajukan ke mitra setelah kamu menambahkan draf baru.
                @endif
            </p>

            @if ($draftCount > 0)
                <x-ui.button href="{{ route('deposits.create') }}" variant="secondary" size="sm">Pilih dan ajukan</x-ui.button>
            @endif
        </div>
    </x-ui.alert>

    <x-ui.card class="mt-6" :padding="false">
        <div class="card-header">
            <div>
                <h2 class="text-base font-semibold text-ink-900">Catatan sampah</h2>
                <p class="mt-0.5 text-sm text-ink-500">
                    {{ number_format($items->total(), 0, ',', '.') }} catatan tersimpan.
                </p>
            </div>
            <a href="{{ route('guide.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">Panduan pemilahan</a>
        </div>

        @if ($items->isEmpty())
            <div class="p-5">
                <x-ui.empty-state
                    title="Belum ada catatan sampah"
                    description="Mulai dari botol plastik atau kardus bekas di rumahmu. Catat berat dan jumlahnya agar mudah diajukan nanti."
                >
                    <x-slot name="action">
                        <x-ui.button href="{{ route('waste-items.create') }}">Catat sampah pertama</x-ui.button>
                    </x-slot>
                </x-ui.empty-state>
            </div>
        @else
            <ul class="divide-y divide-ink-200">
                @foreach ($items as $item)
                    @php
                        $isDraft = $item->status === \App\Enums\WasteItemStatus::Draft;
                    @endphp

                    <li class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex min-w-0 flex-1 items-start gap-3">
                            @if ($item->photo_path)
                                <img
                                    src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->photo_path) }}"
                                    alt="Foto {{ $item->category->name }}"
                                    class="h-14 w-14 shrink-0 rounded-xl border border-ink-200 object-cover"
                                    loading="lazy"
                                >
                            @else
                                <span
                                    class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl"
                                    style="background-color: {{ $item->category->color }}1a; color: {{ $item->category->color }};"
                                    aria-hidden="true"
                                >
                                    <x-ui.icon name="recycle" class="h-6 w-6" />
                                </span>
                            @endif

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-ui.category-chip :category="$item->category" />
                                    @if ($isDraft)
                                        <x-ui.badge variant="warning">Draf</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="info">Sudah diajukan</x-ui.badge>
                                    @endif
                                </div>

                                <p class="mt-1.5 text-sm font-semibold text-ink-900">
                                    {{ number_format((float) $item->estimated_weight, 2, ',', '.') }} kg
                                    <span class="font-normal text-ink-500">· {{ number_format($item->quantity, 0, ',', '.') }} item</span>
                                </p>

                                <p class="mt-0.5 truncate text-xs text-ink-500" title="{{ $item->notes }}">
                                    {{ $item->notes !== null && $item->notes !== '' ? $item->notes : 'Tanpa catatan' }}
                                    · Dicatat {{ $item->created_at->translatedFormat('j M Y') }}
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 sm:justify-end">
                            <div class="text-left sm:text-right">
                                <p class="text-sm font-bold text-ink-900">{{ number_format($item->estimatedPoints(), 0, ',', '.') }} poin</p>
                                <p class="text-xs text-ink-400">estimasi</p>
                            </div>

                            @can('update', $item)
                                <div class="flex items-center gap-2">
                                    <x-ui.button href="{{ route('waste-items.edit', $item) }}" variant="secondary" size="sm" class="min-h-10">Edit</x-ui.button>

                                    <form
                                        method="POST"
                                        action="{{ route('waste-items.destroy', $item) }}"
                                        onsubmit="return confirm('Hapus catatan sampah ini? Tindakan ini tidak dapat dibatalkan.');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger min-h-10">Hapus</button>
                                    </form>
                                </div>
                            @endcan
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($items->hasPages())
                <div class="border-t border-ink-200 px-5 py-4">
                    {{ $items->links() }}
                </div>
            @endif
        @endif
    </x-ui.card>
</x-app-layout>
