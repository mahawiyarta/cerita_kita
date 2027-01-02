<?php

namespace Tests\Feature;

use App\Models\AkunPengguna;
use App\Models\CatatanMood;
use App\Models\LabelEmosi;
use App\Models\SkalaMood;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CeritakitaSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_catatan_mood_relationships_work(): void
    {
        $akun = new AkunPengguna;
        $akun->forceFill([
            'nama' => 'Mahasiswa Uji',
            'email' => 'uji@example.com',
            'password_hash' => 'rahasia',
            'peran' => 'mahasiswa',
        ])->save();

        $skala = SkalaMood::create(['nilai' => 3, 'deskripsi' => 'Netral']);
        $label = LabelEmosi::create(['nama' => 'Tenang', 'is_utama' => false, 'urutan' => 1]);

        $catatan = CatatanMood::create([
            'akun_id' => $akun->id,
            'tanggal' => '2026-11-26',
            'skala_id' => $skala->id,
        ]);
        $catatan->labelEmosi()->attach($label);

        $this->assertSame(1, $akun->catatanMood()->count());
        $this->assertSame(3, $catatan->skala->nilai);
        $this->assertSame('Tenang', $catatan->labelEmosi->first()->nama);
    }
}
