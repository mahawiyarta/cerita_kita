<?php

// Dikerjakan untuk: UC-5.1 Decision & Crisis Support

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class KategoriKeputusan extends Model
{
    protected $table = 'kategori_keputusan';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'nama',
        'deskripsi',
    ];

    /**
     * Mengambil seluruh kategori keputusan.
     * Sesuai operasi findAll() pada Sequence Diagram UC-5.1.
     */
    public static function findAll(): Collection
    {
        return static::query()
            ->orderBy('id')
            ->get(['id', 'nama', 'deskripsi']);
    }

    public function sesiDecisionSupport(): HasMany
    {
        return $this->hasMany(
            SesiDecisionSupport::class,
            'kategori_id'
        );
    }
}
