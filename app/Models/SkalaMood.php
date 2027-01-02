<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('skala_mood')]
#[Fillable(['nilai', 'deskripsi'])]
#[WithoutTimestamps]
class SkalaMood extends Model
{
    public function catatanMood(): HasMany
    {
        return $this->hasMany(CatatanMood::class, 'skala_id');
    }
}
