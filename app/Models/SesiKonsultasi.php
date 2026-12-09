<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Dikerjakan oleh: Asha
class SesiKonsultasi extends Model
{
    protected $table = 'sesi_konsultasi';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
        ];
    }

    public function psikolog(): BelongsTo
    {
        return $this->belongsTo(Psikolog::class, 'psikolog_id');
    }
}
