<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BreathingControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_breathing_page_is_rendered(): void
    {
        $response = $this->get(route('breathing-space'));

        $response->assertOk();
        $response->assertViewIs('breathing-space');
    }

    public function test_start_creates_an_active_breathing_session(): void
    {
        $this->createBreathingTables();
        $guideId = $this->createBreathingGuide();

        $response = $this->postJson('/breathing-space/start');

        $response->assertCreated();
        $response->assertSessionHas('breathing_session_id');
        $this->assertDatabaseHas('sesi_pernapasan', [
            'akun_id' => null,
            'panduan_id' => $guideId,
            'selesai_at' => null,
            'durasi_detik' => 0,
            'status' => 'berlangsung',
        ]);
    }

    public function test_start_returns_service_unavailable_without_a_breathing_guide(): void
    {
        $this->createBreathingTables();

        $response = $this->postJson('/breathing-space/start');

        $response->assertStatus(503);
        $this->assertSame(0, DB::table('sesi_pernapasan')->count());
    }

    public function test_finish_records_elapsed_time_and_completes_the_session(): void
    {
        $this->createBreathingTables();
        $this->createBreathingGuide();
        $startedAt = Carbon::parse('2026-12-01 10:00:00');
        $this->travelTo($startedAt);

        $this->postJson('/breathing-space/start')->assertCreated();
        $this->travelTo($startedAt->copy()->addSeconds(42));

        $response = $this->postJson('/breathing-space/finish');

        $response->assertNoContent();
        $this->assertDatabaseHas('sesi_pernapasan', [
            'durasi_detik' => 42,
            'status' => 'selesai',
        ]);
        $this->assertNotNull(DB::table('sesi_pernapasan')->value('selesai_at'));
        $response->assertSessionMissing('breathing_session_id');
    }

    public function test_finish_returns_conflict_without_an_active_session(): void
    {
        $response = $this->postJson('/breathing-space/finish');

        $response->assertStatus(409);
    }

    private function createBreathingTables(): void
    {
        if (! Schema::hasTable('panduan_durasi_pernapasan')) {
            Schema::create('panduan_durasi_pernapasan', function (Blueprint $table): void {
                $table->id();
                $table->string('nama', 100);
                $table->integer('tarik_detik');
                $table->integer('tahan_detik')->default(0);
                $table->integer('hembus_detik');
                $table->integer('durasi_latihan_detik')->nullable();
            });
        }

        if (! Schema::hasTable('sesi_pernapasan')) {
            Schema::create('sesi_pernapasan', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('akun_id')->nullable();
                $table->foreignId('panduan_id')->constrained('panduan_durasi_pernapasan');
                $table->timestamp('mulai_at');
                $table->timestamp('selesai_at')->nullable();
                $table->integer('durasi_detik');
                $table->string('status', 20);
            });
        }
    }

    private function createBreathingGuide(): int
    {
        return DB::table('panduan_durasi_pernapasan')->insertGetId([
            'nama' => 'Pernapasan Terpandu',
            'tarik_detik' => 4,
            'tahan_detik' => 2,
            'hembus_detik' => 5,
            'durasi_latihan_detik' => null,
        ]);
    }
}
