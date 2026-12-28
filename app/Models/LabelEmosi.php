<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LabelEmosi extends Model
{
    protected $table = 'label_emosi';
    public $timestamps = false;
    protected $fillable = ['nama', 'is_utama', 'urutan'];
    protected $casts = ['is_utama' => 'boolean'];
}
