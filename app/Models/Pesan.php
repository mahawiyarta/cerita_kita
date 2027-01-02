<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('pesan')]
#[Fillable(['percakapan_id', 'pengirim', 'isi'])]
class Pesan extends Model
{
    public const UPDATED_AT = null;

    public function percakapan(): BelongsTo
    {
        return $this->belongsTo(PercakapanAi::class, 'percakapan_id');
    }

    public function saranBalasan(): HasMany
    {
        return $this->hasMany(SaranBalasanCepat::class, 'pesan_id');
    }
}
