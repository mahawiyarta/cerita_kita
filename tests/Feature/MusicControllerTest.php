<?php

namespace Tests\Feature;

use App\Models\MusikRelaksasi;
use Database\Seeders\MusikRelaksasiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MusicControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_music_page_lists_only_available_audio_tracks_and_escapes_track_text(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('music/rain.mp3', 'audio');

        MusikRelaksasi::create([
            'judul' => '<script>alert(1)</script>',
            'deskripsi' => 'Hujan lembut',
            'audio_path' => 'music/rain.mp3',
            'durasi_detik' => 300,
        ]);
        MusikRelaksasi::create([
            'judul' => 'Audio hilang',
            'deskripsi' => 'File belum dipasang',
            'audio_path' => 'music/missing.mp3',
            'durasi_detik' => 300,
        ]);

        $response = $this->get(route('music'));

        $response->assertOk()
            ->assertViewIs('music')
            ->assertSee('Hujan lembut')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('Audio hilang')
            ->assertSee(Storage::disk('public')->url('music/rain.mp3'), false)
            ->assertSee('id="music-preview"', false);
    }

    public function test_music_page_shows_an_empty_state_when_no_track_has_a_playable_file(): void
    {
        Storage::fake('public');

        $response = $this->get(route('music'));

        $response->assertOk()
            ->assertSee('Musik relaksasi belum tersedia.');
    }

    public function test_music_seeder_is_idempotent_and_lists_the_available_track(): void
    {
        $this->assertTrue(Storage::disk('public')->exists(
            'relaxation/light-rain-distant-thunder-july-5-2016.m4a',
        ));

        Storage::fake('public');
        Storage::disk('public')->put(
            'relaxation/light-rain-distant-thunder-july-5-2016.m4a',
            'audio',
        );

        (new MusikRelaksasiSeeder)->run();
        (new MusikRelaksasiSeeder)->run();

        $this->assertSame(1, MusikRelaksasi::query()->count());
        $this->assertDatabaseHas('musik_relaksasi', [
            'judul' => 'Hujan Hutan dan Guntur Jauh',
            'deskripsi' => 'Suasana hutan Midwest saat hujan, dengan guntur jauh dan kicau burung.',
            'audio_path' => 'relaxation/light-rain-distant-thunder-july-5-2016.m4a',
            'durasi_detik' => 110,
        ]);

        $this->get(route('music'))
            ->assertOk()
            ->assertSee('Hujan Hutan dan Guntur Jauh')
            ->assertSee(
                Storage::disk('public')->url(
                    'relaxation/light-rain-distant-thunder-july-5-2016.m4a',
                ),
                false,
            );
    }

    public function test_music_page_skips_malformed_and_traversal_audio_paths(): void
    {
        Storage::fake('public');

        foreach ([
            'Traversal' => '../private/secret.mp3',
            'Absolute path' => '/etc/passwd',
            'Backslash traversal' => 'music\\..\\private\\secret.mp3',
            'Remote URL' => 'https://example.com/audio.mp3',
            'Newline' => "music/track\nname.mp3",
            'Tab' => "music/track\tname.mp3",
        ] as $title => $audioPath) {
            MusikRelaksasi::create([
                'judul' => $title,
                'deskripsi' => 'Invalid audio path',
                'audio_path' => $audioPath,
                'durasi_detik' => 300,
            ]);
        }

        $response = $this->get(route('music'));

        $response->assertOk()
            ->assertSee('Musik relaksasi belum tersedia.')
            ->assertDontSee('data-music-id=', false);
    }

    public function test_breathing_page_exposes_the_selected_track_with_native_audio_controls(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('music/forest.mp3', 'audio');

        $music = MusikRelaksasi::create([
            'judul' => 'Tenang di Alam',
            'deskripsi' => 'Suara hutan dan burung.',
            'audio_path' => 'music/forest.mp3',
            'durasi_detik' => 300,
        ]);

        $response = $this->get(route('breathing-space', [
            'music' => $music->getKey(),
        ]));

        $response->assertOk()
            ->assertSee('Tenang di Alam')
            ->assertSee('id="relaxation-music"', false)
            ->assertSee(Storage::disk('public')->url('music/forest.mp3'), false);
    }
}
