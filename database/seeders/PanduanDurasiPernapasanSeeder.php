<?php

namespace Database\Seeders;

use App\Models\PanduanDurasiPernapasan;
use Illuminate\Database\Seeder;

class PanduanDurasiPernapasanSeeder extends Seeder
{
    public function run(): void
    {
        PanduanDurasiPernapasan::updateOrCreate(
            ['nama' => 'Pernapasan Terpandu'],
            [
                'tarik_detik' => 4,
                'tahan_detik' => 2,
                'hembus_detik' => 5,
                'durasi_latihan_detik' => null,
            ],
        );
    }
}
