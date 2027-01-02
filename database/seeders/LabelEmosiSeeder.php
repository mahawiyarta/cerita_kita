<?php

namespace Database\Seeders;

use App\Models\LabelEmosi;
use Illuminate\Database\Seeder;

class LabelEmosiSeeder extends Seeder
{
    public function run(): void
    {
        $label = [
            ['nama' => 'Cemas', 'is_utama' => true, 'urutan' => 1],
            ['nama' => 'Overwhelmed', 'is_utama' => true, 'urutan' => 2],
            ['nama' => 'Mati Rasa', 'is_utama' => true, 'urutan' => 3],
            ['nama' => 'Biasa Aja', 'is_utama' => true, 'urutan' => 4],
            ['nama' => 'Sedih', 'is_utama' => false, 'urutan' => 5],
            ['nama' => 'Marah', 'is_utama' => false, 'urutan' => 6],
            ['nama' => 'Lelah', 'is_utama' => false, 'urutan' => 7],
            ['nama' => 'Kesepian', 'is_utama' => false, 'urutan' => 8],
            ['nama' => 'Senang', 'is_utama' => false, 'urutan' => 9],
            ['nama' => 'Bersyukur', 'is_utama' => false, 'urutan' => 10],
            ['nama' => 'Tenang', 'is_utama' => false, 'urutan' => 11],
            ['nama' => 'Bingung', 'is_utama' => false, 'urutan' => 12],
        ];

        foreach ($label as $item) {
            LabelEmosi::updateOrCreate(['nama' => $item['nama']], $item);
        }
    }
}
