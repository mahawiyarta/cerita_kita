<?php

namespace Tests\Feature;

use App\Models\AkunPengguna;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ConsultationUc6Test extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Seluruh pengujian memakai SQLite sementara, tidak menyentuh PostgreSQL asli.
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null, 'session.driver' => 'array', 'cache.default' => 'array', 'auth.providers.users.model' => AkunPengguna::class]);
        DB::purge('sqlite');
        foreach ([
            'CREATE TABLE akun_pengguna (id INTEGER PRIMARY KEY, nama TEXT, email TEXT, password_hash TEXT, peran TEXT, mahasiswa_terverifikasi BOOLEAN, created_at TEXT, updated_at TEXT)',
            'CREATE TABLE psikolog (id INTEGER PRIMARY KEY, akun_id INTEGER, nama TEXT)',
            'CREATE TABLE tarif_sesi (id INTEGER PRIMARY KEY, psikolog_id INTEGER, jenis_sesi TEXT, durasi_menit INTEGER, tarif_normal DECIMAL)',
            'CREATE TABLE diskon_mahasiswa (id INTEGER PRIMARY KEY, nama TEXT, jenis_diskon TEXT, nilai DECIMAL, aktif BOOLEAN)',
            'CREATE TABLE jadwal_praktik (id INTEGER PRIMARY KEY, psikolog_id INTEGER)',
            'CREATE TABLE slot_waktu (id INTEGER PRIMARY KEY, jadwal_praktik_id INTEGER, tanggal DATE, jam_mulai TIME, jam_selesai TIME, status TEXT, ditahan_oleh INTEGER, ditahan_sampai DATETIME)',
            'CREATE TABLE sesi_konsultasi (id INTEGER PRIMARY KEY AUTOINCREMENT, pengguna_id INTEGER, psikolog_id INTEGER, slot_waktu_id INTEGER, tarif_sesi_id INTEGER, jenis_sesi TEXT, status TEXT, waktu_mulai DATETIME, waktu_selesai DATETIME, dibuat_at DATETIME DEFAULT CURRENT_TIMESTAMP, batas_pembayaran DATETIME, batas_konfirmasi DATETIME)',
            'CREATE TABLE catatan_sesi (id INTEGER PRIMARY KEY AUTOINCREMENT, sesi_id INTEGER, isi TEXT)',
            'CREATE TABLE pembayaran (id INTEGER PRIMARY KEY AUTOINCREMENT, sesi_id INTEGER, diskon_id INTEGER, metode TEXT, tarif_awal DECIMAL, diskon DECIMAL, total DECIMAL, status TEXT, gateway_ref TEXT UNIQUE, kedaluwarsa_at DATETIME, lunas_at DATETIME)',
            'CREATE TABLE notifikasi (id INTEGER PRIMARY KEY AUTOINCREMENT, akun_id INTEGER, sesi_id INTEGER, isi TEXT, created_at DATETIME DEFAULT CURRENT_TIMESTAMP)',
            'CREATE TABLE panduan_persiapan_sesi (id INTEGER PRIMARY KEY, judul TEXT, isi TEXT, urutan INTEGER)',
        ] as $sql) DB::statement($sql);
        DB::table('akun_pengguna')->insert([
            ['id' => 1, 'nama' => 'Pengguna Uji', 'email' => 'student@example.test', 'peran' => 'mahasiswa', 'mahasiswa_terverifikasi' => true],
            ['id' => 2, 'nama' => 'Psikolog Uji', 'email' => 'psychologist@example.test', 'peran' => 'psikolog', 'mahasiswa_terverifikasi' => false],
            ['id' => 3, 'nama' => 'Pengguna Lain', 'email' => 'other@example.test', 'peran' => 'mahasiswa', 'mahasiswa_terverifikasi' => false],
        ]);
        DB::table('psikolog')->insert(['id' => 1, 'akun_id' => 2, 'nama' => 'Psikolog Uji']);
        DB::table('tarif_sesi')->insert(['id' => 1, 'psikolog_id' => 1, 'jenis_sesi' => 'Online', 'durasi_menit' => 60, 'tarif_normal' => 200000]);
        DB::table('diskon_mahasiswa')->insert(['id' => 1, 'nama' => 'Diskon Uji', 'jenis_diskon' => 'persen', 'nilai' => 25, 'aktif' => true]);
        DB::table('jadwal_praktik')->insert(['id' => 1, 'psikolog_id' => 1]);
        DB::table('slot_waktu')->insert(['id' => 1, 'jadwal_praktik_id' => 1, 'tanggal' => now()->addDay()->toDateString(), 'jam_mulai' => '10:00:00', 'jam_selesai' => '11:00:00', 'status' => 'tersedia']);
        DB::table('panduan_persiapan_sesi')->insert(['id' => 1, 'judul' => 'Persiapan', 'isi' => 'Siapkan catatan.', 'urutan' => 1]);
    }

    private function book(int $user = 1): int
    {
        $this->actingAs(AkunPengguna::findOrFail($user));
        return $this->postJson('/bookings', ['slot_waktu_id' => 1, 'tarif_sesi_id' => 1, 'catatan' => 'Catatan uji.'])
            ->assertCreated()->json('sesi.id');
    }

    private function charge(int $id): string
    {
        $this->post("/bookings/$id/payments", ['metode' => 'virtual_account'])->assertOk()->assertSee('Simulasi bayar berhasil');
        return DB::table('pembayaran')->where('sesi_id', $id)->latest('id')->value('gateway_ref');
    }

    public function test_login_required_and_schedule_booking_hold(): void
    {
        $this->postJson('/bookings', [])->assertUnauthorized();
        $this->actingAs(AkunPengguna::findOrFail(1));
        $this->getJson('/psychologists/1/schedule')->assertOk()->assertJsonPath('slots.0.id', 1);
        $this->postJson('/bookings', ['slot_waktu_id' => 1, 'tarif_sesi_id' => 1, 'catatan' => str_repeat('a', 501)])->assertUnprocessable();
        $id = $this->book();
        $this->assertDatabaseHas('slot_waktu', ['id' => 1, 'status' => 'ditahan', 'ditahan_oleh' => 1]);
        $this->assertDatabaseHas('sesi_konsultasi', ['id' => $id, 'status' => 'Menunggu Pembayaran']);
        $this->assertDatabaseHas('catatan_sesi', ['sesi_id' => $id, 'isi' => 'Catatan uji.']);
        $this->actingAs(AkunPengguna::findOrFail(3));
        $this->postJson('/bookings', ['slot_waktu_id' => 1, 'tarif_sesi_id' => 1])->assertConflict();
        $this->get("/bookings/$id/payment")->assertForbidden();
    }

    public function test_verified_discount_success_and_callback_idempotency(): void
    {
        $id = $this->book();
        $this->get("/bookings/$id/payment")->assertOk()->assertSee('150.000');
        $ref = $this->charge($id);
        $this->charge($id);
        $this->assertDatabaseCount('pembayaran', 1);
        $this->post('/payments/callback', ['gateway_ref' => $ref, 'status' => 'Lunas'])->assertOk()->assertSee('Booking berhasil');
        $this->post('/payments/callback', ['gateway_ref' => $ref, 'status' => 'Gagal'])->assertOk();
        $this->assertDatabaseHas('pembayaran', ['sesi_id' => $id, 'status' => 'Lunas', 'total' => 150000]);
        $this->assertDatabaseHas('sesi_konsultasi', ['id' => $id, 'status' => 'Menunggu Konfirmasi']);
        $this->assertDatabaseHas('slot_waktu', ['id' => 1, 'status' => 'ditahan', 'ditahan_sampai' => null]);
        $this->assertDatabaseCount('notifikasi', 1);
    }

    public function test_unverified_no_discount_failed_then_retry(): void
    {
        $id = $this->book(3);
        $ref = $this->charge($id);
        $this->assertDatabaseHas('pembayaran', ['gateway_ref' => $ref, 'diskon' => 0, 'total' => 200000]);
        $this->post('/payments/callback', ['gateway_ref' => $ref, 'status' => 'Gagal'])->assertOk();
        $this->assertDatabaseHas('pembayaran', ['gateway_ref' => $ref, 'status' => 'Gagal']);
        $new = $this->charge($id);
        $this->assertNotSame($ref, $new);
        $this->post('/payments/callback', ['gateway_ref' => $ref, 'status' => 'Lunas'])->assertOk();
        $this->assertDatabaseHas('pembayaran', ['gateway_ref' => $new, 'status' => 'Menunggu']);
    }

    public function test_late_callback_cancels_and_releases_slot(): void
    {
        $id = $this->book();
        $ref = $this->charge($id);
        $this->travel(16)->minutes();
        $this->post('/payments/callback', ['gateway_ref' => $ref, 'status' => 'Lunas'])->assertOk()->assertSee('Kedaluwarsa');
        $this->assertDatabaseHas('pembayaran', ['gateway_ref' => $ref, 'status' => 'Kedaluwarsa']);
        $this->assertDatabaseHas('sesi_konsultasi', ['id' => $id, 'status' => 'Dibatalkan']);
        $this->assertDatabaseHas('slot_waktu', ['id' => 1, 'status' => 'tersedia', 'ditahan_oleh' => null]);
        $this->travelBack();
    }

    public function test_scheduler_releases_unpaid_booking_without_charge(): void
    {
        $id = $this->book();
        $this->travel(16)->minutes();
        $this->artisan('uc6:expire')->assertSuccessful();
        $this->assertDatabaseHas('sesi_konsultasi', ['id' => $id, 'status' => 'Dibatalkan']);
        $this->assertDatabaseHas('slot_waktu', ['id' => 1, 'status' => 'tersedia']);
        $this->travelBack();
    }
}
