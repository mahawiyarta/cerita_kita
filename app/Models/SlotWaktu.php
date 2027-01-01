<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Dikerjakan oleh: Asha
class SlotWaktu extends Model
{
    protected $table = 'slot_waktu';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['ditahan_sampai' => 'datetime'];
    }
}
