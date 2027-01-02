<?php

namespace Database\Seeders;

use App\Models\MusikRelaksasi;
use Illuminate\Database\Seeder;

class MusikRelaksasiSeeder extends Seeder
{
    public function run(): void
    {
        // M4A converted from this CC0 1.0 WAV by kvgarlic:
        // https://commons.wikimedia.org/wiki/File:Light_Rain_Distant_Thunder_July_5th_2016.wav
        MusikRelaksasi::updateOrCreate(
            [
                'audio_path' => 'relaxation/light-rain-distant-thunder-july-5-2016.m4a',
            ],
            [
                'judul' => 'Hujan Hutan dan Guntur Jauh',
                'deskripsi' => 'Suasana hutan Midwest saat hujan, dengan guntur jauh dan kicau burung.',
                'durasi_detik' => 110,
            ],
        );
    }
}
