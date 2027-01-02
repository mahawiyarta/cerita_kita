<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('sesi_pernapasan')]
#[Fillable(['akun_id', 'panduan_id', 'mulai_at', 'selesai_at', 'durasi_detik', 'status'])]
#[WithoutTimestamps]
class SesiPernapasan extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mulai_at' => 'datetime',
            'selesai_at' => 'datetime',
        ];
    }

    public function akun(): BelongsTo
    {
        return $this->belongsTo(AkunPengguna::class, 'akun_id');
    }

    public function panduan(): BelongsTo
    {
        return $this->belongsTo(PanduanDurasiPernapasan::class, 'panduan_id');
    }

    public function statusPemutaran(): HasMany
    {
        return $this->hasMany(StatusPemutaranMusik::class, 'sesi_pernapasan_id');
    }
}
