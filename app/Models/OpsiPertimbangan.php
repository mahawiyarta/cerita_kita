<?php

// Dikerjakan untuk: UC-5.1 Decision & Crisis Support

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpsiPertimbangan extends Model
{
    protected $table = 'opsi_pertimbangan';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'sesi_decision_id',
        'nama',
        'kelebihan',
        'kekurangan',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
        ];
    }

    /**
     * Menyimpan daftar opsi pertimbangan sebuah sesi.
     * Opsi lama diganti agar urutan tetap konsisten.
     */
    public static function simpanUntukSesi(
        int $sesiId,
        array $opsi
    ): void {
        static::query()
            ->where('sesi_decision_id', $sesiId)
            ->delete();

        $urutan = 1;

        foreach ($opsi as $item) {
            static::query()->create([
                'sesi_decision_id' => $sesiId,
                'nama' => trim((string) ($item['nama'] ?? '')),
                'kelebihan' => trim((string) ($item['kelebihan'] ?? '')),
                'kekurangan' => trim((string) ($item['kekurangan'] ?? '')),
                'urutan' => $urutan,
            ]);

            $urutan++;
        }
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(
            SesiDecisionSupport::class,
            'sesi_decision_id'
        );
    }
}
