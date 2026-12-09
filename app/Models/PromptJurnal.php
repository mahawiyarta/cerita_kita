<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromptJurnal extends Model
{
    protected $table = 'prompt_jurnal';

    protected $primaryKey = 'id';

    protected $fillable = [
        'tanggal',
        'teks',
    ];

    // Tabel prompt_jurnal tidak memiliki timestamps.
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }
}
