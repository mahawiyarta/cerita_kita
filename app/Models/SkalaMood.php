<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SkalaMood extends Model
{
    protected $table = 'skala_mood';
    public $timestamps = false;
    protected $fillable = ['nilai', 'deskripsi'];
}
