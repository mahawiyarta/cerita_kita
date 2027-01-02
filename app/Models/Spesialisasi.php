<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Spesialisasi extends Model
{
    protected $table = 'spesialisasi';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'psikolog_id',
        'nama',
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
