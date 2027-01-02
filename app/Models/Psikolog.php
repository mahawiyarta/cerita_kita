<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Psikolog extends Model
{
    protected $table = 'psikolog';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'akun_id',
        'nama',
        'pengalaman_tahun',
        'bio',
        'lokasi_praktik',
    ];

    protected $casts = [
        'pengalaman_tahun' => 'integer',
    ];

    public function akun(): BelongsTo
    {
        return $this->belongsTo(
            AkunPengguna::class,
            'akun_id',
            'id'
        );
    }

    public function profilPraktik(): HasOne
    {
        return $this->hasOne(
            ProfilPraktik::class,
            'psikolog_id',
            'id'
        );
    }

    public function spesialisasi(): HasMany
    {
        return $this->hasMany(
            Spesialisasi::class,
            'psikolog_id',
            'id'
        );
    }

    public function tarifSesi(): HasMany
    {
        return $this->hasMany(
            TarifSesi::class,
            'psikolog_id',
            'id'
        );
    }
}
