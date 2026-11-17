<?php

namespace Database\Seeders;

use App\Models\WasteCategory;
use Illuminate\Database\Seeder;

class WasteCategorySeeder extends Seeder
{
    /**
     * Seed the waste catalog described in the PRD.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Plastik',
                'slug' => 'plastik',
                'description' => 'Botol PET, gelas plastik, dan kemasan plastik bersih.',
                'examples' => 'Botol air mineral PET, gelas plastik, jerigen, kemasan sachet bersih.',
                'sorting_guide' => 'Kosongkan isi, bilas sisa makanan atau minuman, lalu keringkan. Lepaskan tutup dan label bila memungkinkan.',
                'cleaning_guide' => 'Bilas dengan air bersih, keringkan di tempat terbuka, dan pisahkan tutup plastik.',
                'points_per_kg' => 100,
                'is_recyclable' => true,
                'icon' => 'bottle',
                'color' => '#3b82f6',
            ],
            [
                'name' => 'Kertas',
                'slug' => 'kertas',
                'description' => 'Kertas HVS, koran, majalah, dan brosur.',
                'examples' => 'Kertas HVS bekas, koran, majalah, buku tulis, brosur.',
                'sorting_guide' => 'Jaga agar tetap kering dan tidak kusut. Pisahkan kertas yang terkena minyak atau basah.',
                'cleaning_guide' => 'Simpan di tempat kering, jangan dilipat terlalu rapat, dan buang bagian yang berminyak.',
                'points_per_kg' => 60,
                'is_recyclable' => true,
                'icon' => 'paper',
                'color' => '#f59e0b',
            ],
            [
                'name' => 'Kardus',
                'slug' => 'kardus',
                'description' => 'Kardus bekas paket, kotak makanan, dan dus kemasan.',
                'examples' => 'Kardus paket online, dus mie instan, box sepatu, kotak kue.',
                'sorting_guide' => 'Lipat atau pipihkan kardus agar mudah diangkut. Pastikan tidak basah dan lepaskan selotip berlebih.',
                'cleaning_guide' => 'Lepaskan selotip dan staples, kibaskan sisa isi, lalu pipihkan sebelum disetorkan.',
                'points_per_kg' => 50,
                'is_recyclable' => true,
                'icon' => 'box',
                'color' => '#b45309',
            ],
            [
                'name' => 'Logam',
                'slug' => 'logam',
                'description' => 'Kaleng aluminium, kaleng susu, dan potongan logam rumah tangga.',
                'examples' => 'Kaleng minuman aluminium, kaleng susu, tutup botol logam, sendok bekas.',
                'sorting_guide' => 'Bilas kaleng, keringkan, dan pipihkan bila aman. Pisahkan logam tajam agar tidak melukai petugas.',
                'cleaning_guide' => 'Bilas sisa makanan, keringkan, dan bungkus bagian tajam dengan kertas.',
                'points_per_kg' => 150,
                'is_recyclable' => true,
                'icon' => 'metal',
                'color' => '#64748b',
            ],
            [
                'name' => 'Kaca',
                'slug' => 'kaca',
                'description' => 'Botol kaca, toples, dan pecahan kaca kemasan.',
                'examples' => 'Botol kecap, toples selai, botol sirup, botol saus.',
                'sorting_guide' => 'Bungkus pecahan kaca dengan kertas atau kardus. Jangan mencampur dengan sampah lain yang mudah terluka.',
                'cleaning_guide' => 'Bilas botol utuh, keringkan, dan bungkus pecahan dengan kertas tebal sebelum diserahkan.',
                'points_per_kg' => 40,
                'is_recyclable' => true,
                'icon' => 'glass',
                'color' => '#06b6d4',
            ],
            [
                'name' => 'Elektronik',
                'slug' => 'elektronik',
                'description' => 'Kabel, charger bekas, papan sirkuit, dan perangkat elektronik kecil.',
                'examples' => 'Charger bekas, kabel data, remote, papan sirkuit, mouse rusak.',
                'sorting_guide' => 'Lepaskan baterai bila memungkinkan. Simpan di tempat kering dan serahkan hanya ke mitra yang menerima elektronik.',
                'cleaning_guide' => 'Lepaskan baterai, bersihkan debu, dan jangan membongkar perangkat sendiri.',
                'points_per_kg' => 80,
                'is_recyclable' => true,
                'icon' => 'chip',
                'color' => '#8b5cf6',
            ],
            [
                'name' => 'Organik',
                'slug' => 'organik',
                'description' => 'Sisa makanan, daun, dan sampah dapur yang dapat dikompos.',
                'examples' => 'Sisa sayur, kulit buah, daun kering, ampas kopi.',
                'sorting_guide' => 'Pisahkan dari plastik dan kertas. Tiriskan cairan sebelum dikumpulkan untuk pengomposan.',
                'cleaning_guide' => 'Tiriskan cairan, pisahkan dari kemasan plastik, lalu mulai kompos di rumah.',
                'points_per_kg' => 0,
                'is_recyclable' => true,
                'icon' => 'leaf',
                'color' => '#22c55e',
            ],
            [
                'name' => 'Residu',
                'slug' => 'residu',
                'description' => 'Sampah yang tidak dapat didaur ulang, seperti puntung rokok dan styrofoam kotor.',
                'examples' => 'Styrofoam kotor, puntung rokok, popok, tisu bekas.',
                'sorting_guide' => 'Buang ke tempat sampah residu. Jangan mencampur dengan sampah daur ulang.',
                'cleaning_guide' => 'Tidak perlu dibersihkan. Buang langsung ke tempat sampah residu.',
                'points_per_kg' => 0,
                'is_recyclable' => false,
                'icon' => 'trash',
                'color' => '#78716c',
            ],
        ];

        foreach ($categories as $category) {
            WasteCategory::query()->updateOrCreate(
                ['slug' => $category['slug']],
                [...$category, 'is_active' => true],
            );
        }
    }
}
