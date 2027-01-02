<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('mode_chat')]
#[Fillable(['nama', 'kode', 'deskripsi'])]
#[WithoutTimestamps]
class ModeChat extends Model
{
    public function percakapan(): HasMany
    {
        return $this->hasMany(PercakapanAi::class, 'mode_chat_id');
    }
}
