<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EntriJurnal extends Model
{
    protected $table = 'entri_jurnal';

    protected $primaryKey = 'id';

    protected $fillable = [
        'akun_id',
        'prompt_id',
        'tanggal',
        'judul',
        'konten',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    /**
     * Mengambil data jurnal yang sudah tersimpan.
     * Sesuai operasi ambilDataEksisting() pada Sequence Diagram.
     */
    public static function ambilDataEksisting(
        int $akunId,
        string $tanggal
    ): ?self {
        return static::query()
            ->where('akun_id', $akunId)
            ->whereDate('tanggal', $tanggal)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Menyimpan atau memperbarui data jurnal.
     * Sesuai operasi simpanData() pada Sequence Diagram.
     */
    public static function simpanData(
        int $akunId,
        string $judul,
        string $konten,
        string $tanggal,
        ?int $promptId = null
    ): self {
        $entri = static::ambilDataEksisting($akunId, $tanggal);

        if ($entri === null) {
            $entri = new static();
        }

        $entri->fill([
            'akun_id' => $akunId,
            'prompt_id' => $promptId,
            'tanggal' => $tanggal,
            'judul' => $judul,
            'konten' => $konten,
        ]);

        $entri->save();

        return $entri;
    }

    public function akun(): BelongsTo
    {
        return $this->belongsTo(
            AkunPengguna::class,
            'akun_id'
        );
    }

    public function prompt(): BelongsTo
    {
        return $this->belongsTo(
            PromptJurnal::class,
            'prompt_id'
        );
    }
}
