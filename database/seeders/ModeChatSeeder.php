<?php

namespace Database\Seeders;

use App\Models\ModeChat;
use Illuminate\Database\Seeder;

class ModeChatSeeder extends Seeder
{
    public function run(): void
    {
        ModeChat::updateOrCreate(
            ['kode' => 'curhat'],
            [
                'nama' => 'Mode Curhat',
                'deskripsi' => 'AI mendengarkan dan memvalidasi perasaan tanpa menghakimi.',
            ],
        );

        ModeChat::updateOrCreate(
            ['kode' => 'solusi'],
            [
                'nama' => 'Mode Solusi',
                'deskripsi' => 'AI membantu membedah masalah dan menawarkan langkah praktis.',
            ],
        );
    }
}
