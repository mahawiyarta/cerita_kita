<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('status_pemutaran_musik')]
#[Fillable(['sesi_pernapasan_id', 'musik_id', 'posisi_detik', 'status'])]
class StatusPemutaranMusik extends Model
{
    public const CREATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'updated_at' => 'datetime',
        ];
    }

    public function sesiPernapasan(): BelongsTo
    {
        return $this->belongsTo(SesiPernapasan::class, 'sesi_pernapasan_id');
    }

    public function musik(): BelongsTo
    {
        return $this->belongsTo(MusikRelaksasi::class, 'musik_id');
    }
}
