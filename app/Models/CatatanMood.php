<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CatatanMood extends Model
{
    protected $table = 'catatan_mood';
    protected $fillable = ['akun_id', 'tanggal', 'skala_id'];
    protected $casts = ['tanggal' => 'date'];

    public function skala(): BelongsTo
    {
        return $this->belongsTo(SkalaMood::class, 'skala_id');
    }

    public function labelEmosi(): BelongsToMany
    {
        return $this->belongsToMany(
            LabelEmosi::class,
            'catatan_mood_label_emosi',
            'catatan_mood_id',
            'label_emosi_id'
        );
    }
}
