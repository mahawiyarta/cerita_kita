<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SessionScheduleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo(now('Asia/Jakarta')->startOfDay());
        DB::statement('CREATE TABLE akun_pengguna (id INTEGER PRIMARY KEY)');
        DB::table('akun_pengguna')->insert(['id' => 1]);
        DB::statement('CREATE TABLE jadwal_praktik (id INTEGER PRIMARY KEY, psikolog_id INTEGER)');
        DB::statement('CREATE TABLE slot_waktu (
            id INTEGER PRIMARY KEY, jadwal_praktik_id INTEGER, tanggal TEXT, jam_mulai TEXT, jam_selesai TEXT,
            status TEXT, ditahan_oleh INTEGER, ditahan_sampai TEXT
        )');
        DB::statement('CREATE TABLE sesi_konsultasi (
            id INTEGER PRIMARY KEY, pengguna_id INTEGER, psikolog_id INTEGER, slot_waktu_id INTEGER,
            status TEXT, waktu_mulai TEXT, waktu_selesai TEXT, batas_pembayaran TEXT
        )');
        $account = (new User)->setTable('akun_pengguna')->forceFill(['id' => 1, 'peran' => 'mahasiswa']);
        $this->actingAs($account);
        DB::table('jadwal_praktik')->insert(['id' => 1, 'psikolog_id' => 1]);
        $date = now('Asia/Jakarta')->addDay()->toDateString();
        foreach ([1, 2, 3] as $id) {
            DB::table('slot_waktu')->insert([
                'id' => $id, 'jadwal_praktik_id' => 1, 'tanggal' => $date,
                'jam_mulai' => (9 + $id).':00:00', 'jam_selesai' => (10 + $id).':00:00',
                'status' => $id === 1 ? 'terpesan' : 'tersedia',
            ]);
        }
        DB::table('sesi_konsultasi')->insert([
            'id' => 1, 'pengguna_id' => 1, 'psikolog_id' => 1, 'slot_waktu_id' => 1,
            'status' => 'Terjadwal', 'waktu_mulai' => $date.' 10:00:00', 'waktu_selesai' => $date.' 11:00:00',
        ]);
    }

    public function test_reschedule_cannot_take_a_booking_hold_for_the_same_account(): void
    {
        DB::table('slot_waktu')->where('id', 2)->update([
            'status' => 'ditahan', 'ditahan_oleh' => 1, 'ditahan_sampai' => now('Asia/Jakarta')->addMinutes(15),
        ]);
        $this->get('/sessions/1/reschedule')->assertOk()->assertViewHas('slots', fn ($slots) => $slots->pluck('id')->all() === [3]);
        $this->postJson('/sessions/1/reschedule/hold', ['slot_id' => 2])
            ->assertUnprocessable()->assertJsonValidationErrors('slot_id');
        $this->assertDatabaseHas('slot_waktu', ['id' => 2, 'status' => 'ditahan', 'ditahan_oleh' => 1]);
    }

    public function test_expired_hold_with_an_existing_booking_stays_reserved_until_booking_cleanup(): void
    {
        DB::table('slot_waktu')->where('id', 2)->update([
            'status' => 'ditahan', 'ditahan_oleh' => 1, 'ditahan_sampai' => now('Asia/Jakarta')->subMinute(),
        ]);
        DB::table('sesi_konsultasi')->insert([
            'id' => 2, 'pengguna_id' => 1, 'psikolog_id' => 1, 'slot_waktu_id' => 2, 'status' => 'Menunggu Pembayaran',
        ]);
        $this->postJson('/sessions/1/reschedule/hold', ['slot_id' => 2])
            ->assertUnprocessable()->assertJsonValidationErrors('slot_id');
        $this->assertDatabaseHas('sesi_konsultasi', ['id' => 2, 'status' => 'Menunggu Pembayaran', 'slot_waktu_id' => 2]);
    }

    public function test_rescheduling_releases_the_previous_slot_and_keeps_the_same_session(): void
    {
        $this->postJson('/sessions/1/reschedule/hold', ['slot_id' => 3])->assertOk()->assertSessionHas('reschedule_slots.1', 3);
        $this->patch('/sessions/1/reschedule', ['slot_id' => 3])->assertRedirectToRoute('sesi-saya');
        $this->assertDatabaseHas('sesi_konsultasi', ['id' => 1, 'slot_waktu_id' => 3]);
        $this->assertDatabaseHas('slot_waktu', ['id' => 1, 'status' => 'tersedia']);
        $this->assertDatabaseHas('slot_waktu', ['id' => 3, 'status' => 'terpesan', 'ditahan_oleh' => null]);
        $this->assertDatabaseCount('sesi_konsultasi', 1);
    }
}
