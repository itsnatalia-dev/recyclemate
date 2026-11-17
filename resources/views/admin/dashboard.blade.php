<x-app-layout>
    <x-slot name="title">Dashboard Admin</x-slot>

    <x-ui.page-header
        title="Dashboard Admin"
        description="Ringkasan pengguna, mitra, dan volume sampah platform."
    />

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-ui.stat label="Warga terdaftar" :value="number_format($residentCount, 0, ',', '.')" />
        <x-ui.stat label="Mitra aktif" :value="number_format($partnerCount, 0, ',', '.')" />
        <x-ui.stat label="Kategori aktif" :value="number_format($categoryCount, 0, ',', '.')" />
        <x-ui.stat label="Total setoran" :value="number_format($depositCount, 0, ',', '.')" />
        <x-ui.stat label="Berat tersetor" :value="number_format((float) $totalWeight, 2, ',', '.').' kg'" hint="Dari setoran terverifikasi" />
        <x-ui.stat label="Poin diberikan" :value="number_format((int) $totalPoints, 0, ',', '.')" hint="Akumulasi poin setoran" />
    </div>

    <x-ui.card class="mt-6" title="Setoran terbaru" description="Lima pengajuan setoran terakhir di platform." :padding="false">
        @if ($recentDeposits->isEmpty())
            <div class="p-5">
                <x-ui.empty-state title="Belum ada setoran" description="Setoran warga akan tampil di sini setelah diajukan." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Warga</th>
                            <th>Mitra</th>
                            <th>Jadwal</th>
                            <th>Status</th>
                            <th class="text-right">Poin</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentDeposits as $deposit)
                            <tr>
                                <td class="font-medium text-ink-900">{{ $deposit->user->name }}</td>
                                <td>{{ $deposit->partner->location_name }}</td>
                                <td>{{ $deposit->scheduled_at->translatedFormat('j M Y, H:i') }}</td>
                                <td><x-ui.status-badge :status="$deposit->status" /></td>
                                <td class="text-right font-semibold">{{ number_format($deposit->total_points, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    <x-ui.alert type="info" class="mt-6">
        Pengelolaan kategori, mitra, reward, dan log aktivitas akan tersedia pada fase berikutnya.
    </x-ui.alert>
</x-app-layout>
