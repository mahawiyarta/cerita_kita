<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TarifSesi extends Model
{
    protected $table = 'tarif_sesi';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'psikolog_id',
        'jenis_sesi',
        'durasi_menit',
        'tarif_normal',
    ];

    protected $casts = [
        'durasi_menit' => 'integer',
        'tarif_normal' => 'decimal:2',
    ];

    public function psikolog(): BelongsTo
    {
        return $this->belongsTo(
            Psikolog::class,
            'psikolog_id',
            'id'
        );
    }
}
