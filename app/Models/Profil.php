<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Dikerjakan oleh: Asha
class Profil extends Model
{
    protected $table = 'profil';

    protected $fillable = ['akun_id'];

    public $timestamps = false;
}
