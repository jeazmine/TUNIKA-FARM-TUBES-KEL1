<?php

namespace Database\Seeders;

use App\Models\Area;
use Illuminate\Database\Seeder;

/**
 * Area pengiriman CONTOH.
 *
 * PENTING: nama kota, kecamatan, dan jarak di bawah ini hanya contoh untuk demo,
 * bukan data resmi Tunika Farm. Pemilik harus menggantinya lewat menu
 * "Area Pengiriman" dengan jarak sebenarnya dari kebun.
 *
 * Aman dijalankan berulang: baris yang sama diperbarui, bukan digandakan.
 * Jalankan: php artisan db:seed --class=AreaSeeder
 */
class AreaSeeder extends Seeder
{
    public function run(): void
    {
        $areas = [
            // Dekat (sampai 20 km): minimal 10 kg
            ['Kota Contoh A', 'Kecamatan Dekat 1', 3.5],
            ['Kota Contoh A', 'Kecamatan Dekat 2', 5.0],
            ['Kota Contoh A', 'Kecamatan Dekat 3', 12.0],
            ['Kabupaten Contoh B', 'Kecamatan Batas', 20.0], // tepat 20 km, masih dihitung dekat
            // Jauh (di atas 20 km): minimal 50 kg
            ['Kabupaten Contoh B', 'Kecamatan Jauh 1', 22.0],
            ['Kabupaten Contoh B', 'Kecamatan Jauh 2', 27.5],
            ['Kota Contoh C', 'Kecamatan Jauh 3', 30.0],
            ['Kota Contoh C', 'Kecamatan Jauh 4', 45.0],
        ];

        foreach ($areas as [$city, $district, $km]) {
            Area::updateOrCreate(
                ['city' => $city, 'district' => $district],
                ['distance_km' => $km]
            );
        }
    }
}
