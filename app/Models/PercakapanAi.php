<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('percakapan_ai')]
#[Fillable(['akun_id', 'mode_chat_id', 'status'])]
class PercakapanAi extends Model
{
    public function akun(): BelongsTo
    {
        return $this->belongsTo(AkunPengguna::class, 'akun_id');
    }

    public function modeChat(): BelongsTo
    {
        return $this->belongsTo(ModeChat::class, 'mode_chat_id');
    }

    public function pesan(): HasMany
    {
        return $this->hasMany(Pesan::class, 'percakapan_id');
    }
}
