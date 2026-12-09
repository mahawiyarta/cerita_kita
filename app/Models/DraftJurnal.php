<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DraftJurnal extends Model
{
    protected $table = 'draft_jurnal';

    protected $primaryKey = 'id';

    protected $fillable = [
        'akun_id',
        'tanggal',
        'judul',
        'konten',
        'updated_at',
    ];

    // Tabel draft_jurnal tidak memiliki created_at.
    public const CREATED_AT = null;

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Menyimpan atau memperbarui draft jurnal.
     */
    public static function simpanDraft(
        int $akunId,
        string $judul,
        string $konten,
        string $tanggal
    ): self {
        $draft = static::query()
            ->where('akun_id', $akunId)
            ->whereDate('tanggal', $tanggal)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();

        if ($draft === null) {
            $draft = new static();
        }

        $draft->fill([
            'akun_id' => $akunId,
            'tanggal' => $tanggal,
            'judul' => $judul,
            'konten' => $konten,
            'updated_at' => now(),
        ]);

        $draft->save();

        return $draft;
    }

    public function akun(): BelongsTo
    {
        return $this->belongsTo(
            AkunPengguna::class,
            'akun_id'
        );
    }
}
