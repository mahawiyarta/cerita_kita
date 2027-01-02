<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Table('label_emosi')]
#[Fillable(['nama', 'is_utama', 'urutan'])]
#[WithoutTimestamps]
class LabelEmosi extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_utama' => 'boolean',
        ];
    }

    public function catatanMood(): BelongsToMany
    {
        return $this->belongsToMany(CatatanMood::class, 'catatan_mood_label_emosi', 'label_emosi_id', 'catatan_mood_id');
    }
}
