<?php

// Dikerjakan untuk: UC-5.1 Decision & Crisis Support

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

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
     * Sesuai operasi createMany(sesi, dataOpsi) pada Sequence Diagram
     * UC-5.2 Decision 3.
     *
     * @param  array<int|string, array<string, string>>  $dataOpsi
     * @return Collection<int, self>
     */
    public static function createMany(
        SesiDecisionSupport $sesi,
        array $dataOpsi
    ): Collection {
        static::query()
            ->where('sesi_decision_id', $sesi->id)
            ->delete();

        $hasil = collect();
        $urutan = 1;

        foreach ($dataOpsi as $item) {
            $hasil->push(static::query()->create([
                'sesi_decision_id' => $sesi->id,
                'nama' => trim((string) ($item['nama'] ?? '')),
                'kelebihan' => trim((string) ($item['kelebihan'] ?? '')),
                'kekurangan' => trim((string) ($item['kekurangan'] ?? '')),
                'urutan' => $urutan,
            ]));

            $urutan++;
        }

        return $hasil;
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(
            SesiDecisionSupport::class,
            'sesi_decision_id'
        );
    }
}
