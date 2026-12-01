<?php

// Dikerjakan oleh: fachry2005

namespace Tests\Feature;

use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RefleksiHarianControllerTest extends TestCase
{
    private const AKUN_ID = 7;

    private const AKUN_LAIN = 99;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->markTestSkipped(
                'Tes ini membuat dan menghapus tabel, jadi hanya berjalan di SQLite.'
            );
        }

        $this->withoutVite();
        $this->buatTabel();
    }

    private function buatTabel(): void
    {
        foreach ([
            'ringkasan_refleksi', 'catatan_mood', 'entri_jurnal',
            'skala_mood', 'label_emosi',
        ] as $tabel) {
            Schema::dropIfExists($tabel);
        }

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

        Schema::create('ringkasan_refleksi', function ($table) {
            $table->id();
            $table->unsignedBigInteger('jurnal_id')->unique();
            $table->date('tanggal');
            $table->text('ringkasan');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('skala_mood', function ($table) {
            $table->id();
            $table->smallInteger('nilai');
            $table->string('deskripsi', 50);
        });

        Schema::create('label_emosi', function ($table) {
            $table->id();
            $table->string('nama', 50);
        });

        Schema::create('catatan_mood', function ($table) {
            $table->id();
            $table->unsignedBigInteger('akun_id');
            $table->date('tanggal');
            $table->unsignedBigInteger('skala_id');
            $table->unsignedBigInteger('label_emosi_id');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    private function masukSebagaiAkun(int $id = self::AKUN_ID): static
    {
        return $this->actingAs(new GenericUser(['id' => $id]));
    }

    private function buatEntri(
        int $akunId,
        string $tanggal,
        string $judul = 'Entri',
        ?string $ringkasan = null,
        ?string $createdAt = null,
    ): int {
        $id = DB::table('entri_jurnal')->insertGetId([
            'akun_id' => $akunId,
            'tanggal' => $tanggal,
            'judul' => $judul,
            'konten' => 'Isi jurnal',
            'created_at' => $createdAt ?? '2026-12-01 08:00:00',
            'updated_at' => $createdAt ?? '2026-12-01 08:00:00',
        ]);

        if ($ringkasan !== null) {
            DB::table('ringkasan_refleksi')->insert([
                'jurnal_id' => $id,
                'tanggal' => $tanggal,
                'ringkasan' => $ringkasan,
            ]);
        }

        return $id;
    }

    private function buatMood(
        int $akunId,
        string $tanggal,
        string $label,
        int $nilai = 2,
        string $deskripsi = 'Kurang baik',
    ): void {
        $skalaId = DB::table('skala_mood')->insertGetId([
            'nilai' => $nilai,
            'deskripsi' => $deskripsi,
        ]);
        $labelId = DB::table('label_emosi')->insertGetId(['nama' => $label]);

        DB::table('catatan_mood')->insert([
            'akun_id' => $akunId,
            'tanggal' => $tanggal,
            'skala_id' => $skalaId,
            'label_emosi_id' => $labelId,
        ]);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->buatEntri(self::AKUN_ID, '2026-12-01', 'Rahasia', 'Ringkasan rahasia');

        $this->get('/journal-summary')
            ->assertRedirect(route('login'));
    }

    public function test_pengguna_login_dapat_membuka_halaman(): void
    {
        $this->masukSebagaiAkun()
            ->get('/journal-summary')
            ->assertOk()
            ->assertSee('Refleksi Hari Ini');
    }

    public function test_pengguna_tanpa_jurnal_mendapat_empty_state(): void
    {
        $this->masukSebagaiAkun()
            ->get('/journal-summary')
            ->assertOk()
            ->assertSee('Kamu belum punya entri jurnal.')
            ->assertDontSee('Mood:')
            ->assertDontSee('Dari entri jurnal terakhir');
    }

    public function test_ringkasan_milik_pengguna_ditampilkan(): void
    {
        $this->buatEntri(
            self::AKUN_ID,
            '2026-12-01',
            'Refleksi 1 Desember 2026',
            'Kamu sering merasa kesulitan mengelola tekanan akademik.'
        );

        $this->masukSebagaiAkun()
            ->get('/journal-summary')
            ->assertOk()
            ->assertSee('Kamu sering merasa kesulitan mengelola tekanan akademik.')
            ->assertSee('Dari entri jurnal terakhir (1 Desember 2026).');
    }

    public function test_entri_tanpa_ringkasan_tidak_menampilkan_data_palsu(): void
    {
        $this->buatEntri(self::AKUN_ID, '2026-12-01');

        $this->masukSebagaiAkun()
            ->get('/journal-summary')
            ->assertOk()
            ->assertSee('Ringkasan untuk entri ini belum tersedia.')
            ->assertSee('Dari entri jurnal terakhir (1 Desember 2026).')
            ->assertDontSee('Kamu sering merasa kesulitan')
            ->assertDontSee('Cemas')
            ->assertDontSee('Mood dominan');
    }

    public function test_ringkasan_kosong_diperlakukan_sebagai_belum_tersedia(): void
    {
        $this->buatEntri(self::AKUN_ID, '2026-12-01', 'Entri', '   ');

        $this->masukSebagaiAkun()
            ->get('/journal-summary')
            ->assertSee('Ringkasan untuk entri ini belum tersedia.');
    }

    public function test_entri_terbaru_dipilih_berdasarkan_tanggal(): void
    {
        $this->buatEntri(self::AKUN_ID, '2026-12-01', 'Baru', 'Ringkasan terbaru');
        $this->buatEntri(self::AKUN_ID, '2026-11-20', 'Lama', 'Ringkasan lama');

        $this->masukSebagaiAkun()
            ->get('/journal-summary')
            ->assertSee('Ringkasan terbaru')
            ->assertDontSee('Ringkasan lama');
    }

    public function test_entri_pada_tanggal_sama_memakai_yang_dibuat_terakhir(): void
    {
        $this->buatEntri(
            self::AKUN_ID, '2026-12-01', 'Pagi', 'Ringkasan pagi',
            '2026-12-01 01:00:00'
        );
        $this->buatEntri(
            self::AKUN_ID, '2026-12-01', 'Malam', 'Ringkasan malam',
            '2026-12-01 14:00:00'
        );

        $this->masukSebagaiAkun()
            ->get('/journal-summary')
            ->assertSee('Ringkasan malam')
            ->assertDontSee('Ringkasan pagi');
    }

    public function test_mood_pada_tanggal_jurnal_ditampilkan_dari_database(): void
    {
        $this->buatEntri(self::AKUN_ID, '2026-12-01', 'Entri', 'Ringkasan');
        $this->buatMood(self::AKUN_ID, '2026-12-01', 'Cemas', 2, 'Kurang baik');

        $this->masukSebagaiAkun()
            ->get('/journal-summary')
            ->assertOk()
            ->assertSee('<strong>Cemas</strong>', false)
            ->assertSee('Kurang baik')
            ->assertDontSee('Mood dominan');
    }

    public function test_mood_tanggal_lain_tidak_ditampilkan(): void
    {
        $this->buatEntri(self::AKUN_ID, '2026-12-01', 'Entri', 'Ringkasan');
        $this->buatMood(self::AKUN_ID, '2026-11-25', 'Sedih');

        $this->masukSebagaiAkun()
            ->get('/journal-summary')
            ->assertDontSee('Sedih')
            ->assertSee('Mood: belum ada catatan mood pada tanggal ini.');
    }

    public function test_beberapa_mood_pada_tanggal_sama_ditampilkan_tanpa_disimpulkan(): void
    {
        $this->buatEntri(self::AKUN_ID, '2026-12-01', 'Entri', 'Ringkasan');
        $this->buatMood(self::AKUN_ID, '2026-12-01', 'Cemas');
        $this->buatMood(self::AKUN_ID, '2026-12-01', 'Lega', 4, 'Baik');

        $this->masukSebagaiAkun()
            ->get('/journal-summary')
            ->assertSee('<strong>Cemas</strong>', false)
            ->assertSee('<strong>Lega</strong>', false)
            ->assertDontSee('Mood dominan');
    }

    public function test_data_antar_pengguna_tidak_tercampur(): void
    {
        $this->buatEntri(self::AKUN_ID, '2026-11-30', 'Milikku', 'Ringkasan milikku');
        $this->buatMood(self::AKUN_ID, '2026-11-30', 'Tenang', 4, 'Baik');
        $this->buatEntri(self::AKUN_LAIN, '2026-12-01', 'Orang lain', 'Ringkasan orang lain');
        $this->buatMood(self::AKUN_LAIN, '2026-12-01', 'Marah');
        $this->buatMood(self::AKUN_LAIN, '2026-11-30', 'Takut');

        $this->masukSebagaiAkun()
            ->get('/journal-summary')
            ->assertSee('Ringkasan milikku')
            ->assertSee('Tenang')
            ->assertDontSee('Ringkasan orang lain')
            ->assertDontSee('Marah')
            ->assertDontSee('Takut');

        $this->masukSebagaiAkun(self::AKUN_LAIN)
            ->get('/journal-summary')
            ->assertSee('Ringkasan orang lain')
            ->assertSee('Marah')
            ->assertDontSee('Ringkasan milikku')
            ->assertDontSee('Tenang');
    }

    public function test_pengguna_tanpa_jurnal_tidak_melihat_jurnal_pengguna_lain(): void
    {
        $this->buatEntri(self::AKUN_LAIN, '2026-12-01', 'Orang lain', 'Ringkasan orang lain');

        $this->masukSebagaiAkun()
            ->get('/journal-summary')
            ->assertSee('Kamu belum punya entri jurnal.')
            ->assertDontSee('Ringkasan orang lain');
    }

    public function test_konten_ringkasan_di_escape(): void
    {
        $this->buatEntri(
            self::AKUN_ID, '2026-12-01', 'Entri',
            '<script>alert(1)</script>'
        );

        $this->masukSebagaiAkun()
            ->get('/journal-summary')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_navigasi_ke_decision_dan_chat_ai_tetap_ada(): void
    {
        $this->masukSebagaiAkun()
            ->get('/journal-summary')
            ->assertSee('href="' . route('decision') . '"', false)
            ->assertSee('href="' . route('chat-option') . '"', false)
            ->assertSee('Decision &amp; Crisis Support', false)
            ->assertSee('Chat Dengan AI');
    }

    public function test_route_ringkasan_tidak_duplikat_dan_route_jurnal_tetap_ada(): void
    {
        $this->assertSame(
            1,
            collect(app('router')->getRoutes()->getRoutes())
                ->filter(fn ($r) => $r->uri() === 'journal-summary')
                ->count()
        );
        $this->assertTrue(app('router')->has('journal'));
        $this->assertTrue(app('router')->has('journal.store'));
        $this->assertTrue(app('router')->has('journal.draft'));
    }
}
