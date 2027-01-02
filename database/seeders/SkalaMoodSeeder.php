<?php

namespace Database\Seeders;

use App\Models\SkalaMood;
use Illuminate\Database\Seeder;

class SkalaMoodSeeder extends Seeder
{
    public function run(): void
    {
        $skala = [
            1 => 'Buruk',
            2 => 'Kurang Baik',
            3 => 'Netral',
            4 => 'Cukup Baik',
            5 => 'Baik',
        ];

        foreach ($skala as $nilai => $deskripsi) {
            SkalaMood::updateOrCreate(['nilai' => $nilai], ['deskripsi' => $deskripsi]);
        }
    }
}
