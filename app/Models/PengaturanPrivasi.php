<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Dikerjakan oleh: Asha
class PengaturanPrivasi extends Model
{
    protected $table = 'pengaturan_privasi';

    protected $fillable = ['akun_id'];

    public $timestamps = false;
}
