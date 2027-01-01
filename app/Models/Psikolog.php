<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Dikerjakan oleh: Asha
class Psikolog extends Model
{
    protected $table = 'psikolog';

    public $timestamps = false;

    public function ulasan(): HasMany
    {
        return $this->hasMany(Ulasan::class, 'psikolog_id');
    }
}
