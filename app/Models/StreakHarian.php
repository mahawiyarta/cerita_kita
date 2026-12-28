<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StreakHarian extends Model
{
    protected $table = 'streak_harian';
    protected $fillable = ['akun_id', 'jumlah_hari', 'tanggal_terakhir'];
    protected $casts = ['tanggal_terakhir' => 'date'];
}
