<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('saran_balasan_cepat')]
#[Fillable(['pesan_id', 'teks', 'urutan'])]
#[WithoutTimestamps]
class SaranBalasanCepat extends Model
{
    public function pesan(): BelongsTo
    {
        return $this->belongsTo(Pesan::class, 'pesan_id');
    }
}
