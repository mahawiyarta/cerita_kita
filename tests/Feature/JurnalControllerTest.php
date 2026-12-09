<?php

// Dikerjakan oleh: fachry2005

namespace Tests\Feature;

use Illuminate\Auth\GenericUser;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class JurnalControllerTest extends TestCase
{
    private const AKUN_ID = 7;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->markTestSkipped(
                'Tes ini membuat dan menghapus tabel, jadi hanya berjalan di SQLite.'
            );
        }

        $this->withoutVite();
        $this->buatTabelJurnal();

        Carbon::setTestNow('2026-12-01 03:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function buatTabelJurnal(): void
    {
        foreach (['entri_jurnal', 'draft_jurnal', 'prompt_jurnal'] as $tabel) {
            Schema::dropIfExists($tabel);
        }

        Schema::create('prompt_jurnal', function ($table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->text('teks');
        });

        Schema::create('draft_jurnal', function ($table) {
            $table->id();
            $table->unsignedBigInteger('akun_id');
            $table->date('tanggal');
            $table->string('judul', 150)->nullable();
            $table->text('konten')->nullable();
            $table->timestamp('updated_at')->useCurrent();
        });

        Schema::create('entri_jurnal', function ($table) {
            $table->id();
            $table->unsignedBigInteger('akun_id');
            $table->unsignedBigInteger('prompt_id')->nullable();
            $table->date('tanggal');
            $table->string('judul', 150);
            $table->text('konten');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();
        });
    }

    private function masukSebagaiAkun(int $id = self::AKUN_ID): static
    {
        return $this->actingAs(new GenericUser(['id' => $id]));
    }

    public function test_tamu_diarahkan_ke_login_dan_tidak_bisa_menyimpan(): void
    {
        $this->get('/journal')->assertRedirect(route('login'));

        $this->postJson('/journal/draft', ['konten' => 'halo'])
            ->assertUnauthorized();
        $this->postJson('/journal', ['konten' => 'halo'])
            ->assertUnauthorized();

        $this->assertSame(0, DB::table('draft_jurnal')->count());
        $this->assertSame(0, DB::table('entri_jurnal')->count());
    }

    public function test_halaman_menampilkan_prompt_hari_ini_dari_database(): void
    {
        DB::table('prompt_jurnal')->insert([
            ['tanggal' => '2026-11-30', 'teks' => 'Prompt kemarin'],
            ['tanggal' => '2026-12-01', 'teks' => 'Apa yang kamu syukuri?'],
        ]);

        $this->masukSebagaiAkun()
            ->get('/journal')
            ->assertOk()
            ->assertSee('Apa yang kamu syukuri?')
            ->assertDontSee('Prompt kemarin');
    }

    public function test_halaman_memakai_prompt_bawaan_jika_belum_ada_prompt(): void
    {
        $this->masukSebagaiAkun()
            ->get('/journal')
            ->assertOk()
            ->assertSee('Apa satu hal kecil yang paling menguras energimu hari ini?');
    }

    public function test_tanggal_mengikuti_zona_waktu_jakarta(): void
    {
        Carbon::setTestNow('2026-11-30 20:00:00');

        DB::table('prompt_jurnal')->insert([
            'tanggal' => '2026-12-01',
            'teks' => 'Prompt tanggal Jakarta',
        ]);

        $this->masukSebagaiAkun()
            ->get('/journal')
            ->assertSee('Prompt tanggal Jakarta');
    }

    public function test_draft_disimpan_lalu_diperbarui_tanpa_duplikat(): void
    {
        $this->masukSebagaiAkun();

        $this->postJson('/journal/draft', ['konten' => 'Draft <b>awal</b>'])
            ->assertOk()
            ->assertJson(['status' => 'tersimpan']);
        $this->postJson('/journal/draft', ['konten' => 'Draft kedua'])
            ->assertOk();

        $this->assertSame(1, DB::table('draft_jurnal')->count());
        $this->assertDatabaseHas('draft_jurnal', [
            'akun_id' => self::AKUN_ID,
            'tanggal' => '2026-12-01',
            'konten' => 'Draft kedua',
        ]);
    }

    public function test_draft_kosong_menghapus_draft_yang_ada(): void
    {
        $this->masukSebagaiAkun();

        $this->postJson('/journal/draft', ['konten' => 'Ada isi'])->assertOk();
        $this->postJson('/journal/draft', ['konten' => ''])
            ->assertOk()
            ->assertJson(['status' => 'kosong']);

        $this->assertSame(0, DB::table('draft_jurnal')->count());
    }

    public function test_draft_dipulihkan_hanya_untuk_akun_dan_hari_yang_sama(): void
    {
        DB::table('draft_jurnal')->insert([
            ['akun_id' => self::AKUN_ID, 'tanggal' => '2026-12-01', 'konten' => 'Draft milikku'],
            ['akun_id' => 99, 'tanggal' => '2026-12-01', 'konten' => 'Draft orang lain'],
            ['akun_id' => self::AKUN_ID, 'tanggal' => '2026-11-30', 'konten' => 'Draft kemarin'],
        ]);

        $this->masukSebagaiAkun()
            ->get('/journal')
            ->assertSee('Draft milikku')
            ->assertDontSee('Draft orang lain')
            ->assertDontSee('Draft kemarin');
    }

    public function test_refleksi_kosong_ditolak(): void
    {
        $this->masukSebagaiAkun();

        foreach ([null, '', '   ', '<div><br></div>', '<p>&nbsp;</p>', '<script>x</script>'] as $konten) {
            $this->postJson('/journal', ['konten' => $konten])
                ->assertStatus(422)
                ->assertJsonValidationErrors('konten');
        }

        $this->assertSame(0, DB::table('entri_jurnal')->count());
    }

    public function test_refleksi_disimpan_ke_entri_jurnal_dan_draft_dihapus(): void
    {
        $promptId = DB::table('prompt_jurnal')->insertGetId([
            'tanggal' => '2026-12-01',
            'teks' => 'Prompt hari ini',
        ]);
        DB::table('draft_jurnal')->insert([
            'akun_id' => self::AKUN_ID,
            'tanggal' => '2026-12-01',
            'konten' => 'Draft lama',
        ]);
        DB::table('draft_jurnal')->insert([
            'akun_id' => 99,
            'tanggal' => '2026-12-01',
            'konten' => 'Draft orang lain',
        ]);

        $this->masukSebagaiAkun()
            ->postJson('/journal', ['konten' => 'Hari ini <b>melelahkan</b> 😔'])
            ->assertCreated()
            ->assertJson(['redirect' => route('journal-summary')]);

        $this->assertDatabaseHas('entri_jurnal', [
            'akun_id' => self::AKUN_ID,
            'prompt_id' => $promptId,
            'tanggal' => '2026-12-01',
            'judul' => 'Refleksi 1 Desember 2026',
            'konten' => 'Hari ini <b>melelahkan</b> 😔',
        ]);
        $this->assertDatabaseMissing('draft_jurnal', ['akun_id' => self::AKUN_ID]);
        $this->assertDatabaseHas('draft_jurnal', ['akun_id' => 99]);
    }

    public function test_refleksi_tanpa_prompt_hari_ini_menyimpan_prompt_id_null(): void
    {
        $this->masukSebagaiAkun()
            ->postJson('/journal', ['konten' => 'Tanpa prompt'])
            ->assertCreated();

        $this->assertDatabaseHas('entri_jurnal', [
            'akun_id' => self::AKUN_ID,
            'prompt_id' => null,
        ]);
    }

    public function test_html_berbahaya_dibersihkan_sebelum_disimpan(): void
    {
        $this->masukSebagaiAkun()
            ->postJson('/journal', [
                'konten' => '<div onclick="x()"><i style="color:red">teks</i>'
                    . '<script>alert(1)</script><img src=x onerror=alert(1)>'
                    . '<a href="javascript:alert(1)">tautan</a></div>',
            ])
            ->assertCreated();

        $this->assertSame(
            '<div><i>teks</i>tautan</div>',
            DB::table('entri_jurnal')->value('konten')
        );
    }

    public function test_isi_terlalu_panjang_ditolak(): void
    {
        $this->masukSebagaiAkun()
            ->postJson('/journal', ['konten' => str_repeat('a', 50001)])
            ->assertStatus(422)
            ->assertJsonValidationErrors('konten');
    }
}
