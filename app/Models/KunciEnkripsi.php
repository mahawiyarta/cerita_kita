<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Dikerjakan oleh: Asha
class KunciEnkripsi extends Model
{
    protected $table = 'kunci_enkripsi';

    protected $fillable = ['akun_id', 'key_reference'];

    public $timestamps = false;
}
