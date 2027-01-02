<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('panduan_durasi_pernapasan')]
#[Fillable(['nama', 'tarik_detik', 'tahan_detik', 'hembus_detik', 'durasi_latihan_detik'])]
#[WithoutTimestamps]
class PanduanDurasiPernapasan extends Model
{
    public function sesiPernapasan(): HasMany
    {
        return $this->hasMany(SesiPernapasan::class, 'panduan_id');
    }
}
