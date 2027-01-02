<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

#[Table('musik_relaksasi')]
#[Fillable(['judul', 'deskripsi', 'audio_path', 'durasi_detik'])]
#[WithoutTimestamps]
class MusikRelaksasi extends Model
{
    public static function isSafeAudioPath(?string $path): bool
    {
        if (
            ! filled($path)
            || trim($path) !== $path
            || preg_match('/\p{C}/u', $path) !== 0
            || str_starts_with($path, '/')
            || str_contains($path, '\\')
            || str_contains($path, '%')
            || str_contains($path, '?')
            || str_contains($path, '#')
            || preg_match('/^[a-z][a-z0-9+.-]*:/i', $path) === 1
        ) {
            return false;
        }

        $segments = explode('/', $path);

        return ! in_array('', $segments, true)
            && ! in_array('.', $segments, true)
            && ! in_array('..', $segments, true);
    }

    /**
     * @return Collection<int, array{id: int, title: string, description: string, audio_url: string, duration_label: string}>
     */
    public static function availableForPlayback(): Collection
    {
        $disk = Storage::disk('public');

        return static::query()
            ->orderBy('id')
            ->get()
            ->filter(fn (self $music): bool => static::isSafeAudioPath($music->audio_path)
                && $disk->exists($music->audio_path))
            ->map(fn (self $music): array => [
                'id' => $music->getKey(),
                'title' => $music->judul,
                'description' => $music->deskripsi,
                'audio_url' => $disk->url($music->audio_path),
                'duration_label' => sprintf(
                    '%d:%02d',
                    intdiv($music->durasi_detik, 60),
                    $music->durasi_detik % 60,
                ),
            ])
            ->values();
    }

    public function statusPemutaran(): HasMany
    {
        return $this->hasMany(StatusPemutaranMusik::class, 'musik_id');
    }
}
