<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

// Dikerjakan oleh: Asha
class SesiKonsultasi extends Model
{
    protected $table = 'sesi_konsultasi';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
            'batas_pembayaran' => 'datetime',
            'batas_konfirmasi' => 'datetime',
        ];
    }

    public function psikolog(): BelongsTo
    {
        return $this->belongsTo(Psikolog::class, 'psikolog_id');
    }

    public function ulasan(): HasOne
    {
        return $this->hasOne(Ulasan::class, 'sesi_id');
    }
}
