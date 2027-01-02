<?php

namespace Tests\Feature;

use App\Models\MusikRelaksasi;
use App\Models\PanduanDurasiPernapasan;
use App\Models\SesiPernapasan;
use App\Models\StatusPemutaranMusik;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MusikRelaksasiControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_renders_available_relaxation_music(): void
    {
        Storage::fake('public');
        $track = $this->createMusicTrack('Hujan Hutan', 'relaxation/rain.m4a');

        $response = $this->get(route('music-relaksasi.index'));

        $response->assertOk()
            ->assertViewIs('music')
            ->assertViewHas('selectedMusicId', null)
            ->assertSee($track->judul);
    }

    public function test_show_passes_the_selected_music_id_to_the_view(): void
    {
        Storage::fake('public');
        $track = $this->createMusicTrack('Hujan Hutan', 'relaxation/rain.m4a');

        $response = $this->get(route('music-relaksasi.show', $track));

        $response->assertOk()
            ->assertViewIs('music')
            ->assertViewHas('selectedMusicId', $track->getKey())
            ->assertSee($track->judul);
    }

    public function test_play_music_requires_an_active_breathing_session(): void
    {
        Storage::fake('public');
        $track = $this->createMusicTrack('Hujan Hutan', 'relaxation/rain.m4a');

        $response = $this->postJson(route('music-relaksasi.play'), [
            'musik_id' => $track->getKey(),
        ]);

        $response->assertStatus(409);
        $this->assertDatabaseCount('status_pemutaran_musik', 0);
    }

    public function test_play_music_stores_status_and_marks_previous_track_finished(): void
    {
        Storage::fake('public');
        $first = $this->createMusicTrack('Trek Satu', 'relaxation/one.m4a');
        $second = $this->createMusicTrack('Trek Dua', 'relaxation/two.m4a');
        $session = $this->createActiveBreathingSession();

        $this->withSession(['breathing_session_id' => $session->getKey()])
            ->postJson(route('music-relaksasi.play'), [
                'musik_id' => $first->getKey(),
                'posisi_detik' => 12,
            ])
            ->assertCreated();

        $this->withSession(['breathing_session_id' => $session->getKey()])
            ->postJson(route('music-relaksasi.play'), [
                'musik_id' => $second->getKey(),
                'posisi_detik' => 0,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('status_pemutaran_musik', [
            'sesi_pernapasan_id' => $session->getKey(),
            'musik_id' => $first->getKey(),
            'status' => 'selesai',
        ]);
        $this->assertDatabaseHas('status_pemutaran_musik', [
            'sesi_pernapasan_id' => $session->getKey(),
            'musik_id' => $second->getKey(),
            'posisi_detik' => 0,
            'status' => 'putar',
        ]);
    }

    public function test_control_updates_playback_state_and_rejects_invalid_status(): void
    {
        Storage::fake('public');
        $track = $this->createMusicTrack('Hujan Hutan', 'relaxation/rain.m4a');
        $session = $this->createActiveBreathingSession();

        $this->withSession(['breathing_session_id' => $session->getKey()])
            ->postJson(route('music-relaksasi.control'), [
                'musik_id' => $track->getKey(),
                'status' => 'pause',
                'posisi_detik' => 35,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('status_pemutaran_musik', [
            'sesi_pernapasan_id' => $session->getKey(),
            'musik_id' => $track->getKey(),
            'posisi_detik' => 35,
            'status' => 'pause',
        ]);

        $this->withSession(['breathing_session_id' => $session->getKey()])
            ->postJson(route('music-relaksasi.control'), [
                'musik_id' => $track->getKey(),
                'status' => 'invalid',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_control_returns_conflict_for_stale_breathing_session_id(): void
    {
        Storage::fake('public');
        $track = $this->createMusicTrack('Hujan Hutan', 'relaxation/rain.m4a');

        $response = $this->withSession(['breathing_session_id' => 999999])
            ->postJson(route('music-relaksasi.control'), [
                'musik_id' => $track->getKey(),
                'status' => 'pause',
                'posisi_detik' => 5,
            ]);

        $response->assertStatus(409)
            ->assertSessionMissing('breathing_session_id');
        $this->assertDatabaseCount('status_pemutaran_musik', 0);
    }

    public function test_finish_marks_active_playback_rows_as_finished(): void
    {
        Storage::fake('public');
        $track = $this->createMusicTrack('Hujan Hutan', 'relaxation/rain.m4a');
        $session = $this->createActiveBreathingSession();
        StatusPemutaranMusik::query()->create([
            'sesi_pernapasan_id' => $session->getKey(),
            'musik_id' => $track->getKey(),
            'posisi_detik' => 20,
            'status' => 'putar',
        ]);

        $this->withSession(['breathing_session_id' => $session->getKey()])
            ->postJson(route('music-relaksasi.finish'))
            ->assertOk();

        $this->assertDatabaseHas('status_pemutaran_musik', [
            'sesi_pernapasan_id' => $session->getKey(),
            'musik_id' => $track->getKey(),
            'status' => 'selesai',
        ]);
    }

    private function createMusicTrack(string $title, string $path): MusikRelaksasi
    {
        Storage::disk('public')->put($path, 'fake audio content');

        return MusikRelaksasi::query()->create([
            'judul' => $title,
            'deskripsi' => 'Suara alam untuk relaksasi.',
            'audio_path' => $path,
            'durasi_detik' => 110,
        ]);
    }

    private function createActiveBreathingSession(): SesiPernapasan
    {
        $guide = PanduanDurasiPernapasan::query()->create([
            'nama' => 'Pernapasan Terpandu',
            'tarik_detik' => 4,
            'tahan_detik' => 2,
            'hembus_detik' => 5,
            'durasi_latihan_detik' => null,
        ]);

        return SesiPernapasan::query()->create([
            'akun_id' => null,
            'panduan_id' => $guide->getKey(),
            'mulai_at' => now(),
            'selesai_at' => null,
            'durasi_detik' => 0,
            'status' => 'berlangsung',
        ]);
    }
}
