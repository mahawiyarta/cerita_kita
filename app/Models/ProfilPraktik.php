<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfilPraktik extends Model
{
    protected $table = 'profil_praktik';

    protected $primaryKey = 'id';

    const CREATED_AT = null;

    const UPDATED_AT = 'updated_at';

    public $timestamps = true;

    protected $fillable = [
        'psikolog_id',
        'pengalaman',
        'metode_terapi',
        'bahasa',
        'tag_utama',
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
