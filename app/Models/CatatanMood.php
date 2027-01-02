<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Table('catatan_mood')]
#[Fillable(['akun_id', 'tanggal', 'skala_id'])]
class CatatanMood extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function akun(): BelongsTo
    {
        return $this->belongsTo(AkunPengguna::class, 'akun_id');
    }

    public function skala(): BelongsTo
    {
        return $this->belongsTo(SkalaMood::class, 'skala_id');
    }

    public function labelEmosi(): BelongsToMany
    {
        return $this->belongsToMany(LabelEmosi::class, 'catatan_mood_label_emosi', 'catatan_mood_id', 'label_emosi_id');
    }
}
