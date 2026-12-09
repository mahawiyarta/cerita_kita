<?php

// Dikerjakan untuk: UC-5.2 Decision 3 - Ringkasan Pertimbangan

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class RekomendasiLangkah extends Model
{
    protected $table = 'rekomendasi_langkah';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'sesi_decision_id',
        'isi',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
        ];
    }

    /**
     * Menyusun dan menyimpan rekomendasi langkah untuk sebuah sesi.
     * Sesuai operasi generate(sesi, daftarOpsi) pada Sequence Diagram
     * UC-5.2 Decision 3.
     *
     * Aturan bersifat deterministik dan hanya memakai data opsi yang
     * diisi pengguna: jumlah poin kelebihan/kekurangan tiap opsi dan
     * poin kekurangan pertama pada opsi dengan selisih terbaik.
     *
     * @param  Collection<int, OpsiPertimbangan>  $daftarOpsi
     * @return Collection<int, self>
     */
    public static function generate(
        SesiDecisionSupport $sesi,
        Collection $daftarOpsi
    ): Collection {
        $langkah = static::susunLangkah($daftarOpsi->values());

        static::query()
            ->where('sesi_decision_id', $sesi->id)
            ->delete();

        $hasil = collect();
        $urutan = 1;

        foreach ($langkah as $isi) {
            $hasil->push(static::query()->create([
                'sesi_decision_id' => $sesi->id,
                'isi' => $isi,
                'urutan' => $urutan,
            ]));

            $urutan++;
        }

        return $hasil;
    }

    /**
     * Menyusun teks rekomendasi berdasarkan data opsi.
     *
     * @param  Collection<int, OpsiPertimbangan>  $opsi
     * @return array<int, string>
     */
    private static function susunLangkah(
        Collection $opsi
    ): array {
        if ($opsi->isEmpty()) {
            return [];
        }

        $ringkasan = $opsi->map(function (
            OpsiPertimbangan $item
        ): array {
            $kelebihan = static::hitungPoin($item->kelebihan);
            $kekurangan = static::hitungPoin($item->kekurangan);

            return [
                'nama' => trim((string) $item->nama),
                'kelebihan' => $kelebihan,
                'kekurangan' => $kekurangan,
                'selisih' => $kelebihan - $kekurangan,
                'poinKekurangan' => static::poinPertama(
                    $item->kekurangan
                ),
                'urutan' => (int) $item->urutan,
            ];
        });

        $langkah = [];

        // Langkah 1: perbandingan jumlah poin tiap opsi.
        $perbandingan = $ringkasan
            ->map(fn (array $item): string => sprintf(
                '%s (%d kelebihan, %d kekurangan, selisih %d)',
                $item['nama'],
                $item['kelebihan'],
                $item['kekurangan'],
                $item['selisih']
            ))
            ->implode('; ');

        $langkah[] = 'Perbandingan jumlah poin: '.$perbandingan.'.';

        // Langkah 2: opsi dengan selisih terbaik.
        $terbaik = $ringkasan
            ->sortBy([
                fn (array $a, array $b): int => $b['selisih'] <=> $a['selisih'],
                fn (array $a, array $b): int => $a['urutan'] <=> $b['urutan'],
            ])
            ->first();

        $selisihSama = $ringkasan
            ->pluck('selisih')
            ->unique()
            ->count() === 1;

        if ($selisihSama) {
            $langkah[] = 'Kedua pilihan memiliki selisih kelebihan dan '
                .'kekurangan yang sama, sehingga belum ada pilihan '
                .'yang lebih menonjol dari sisi jumlah poin.';
        } else {
            $langkah[] = sprintf(
                'Pilihan %s memiliki selisih terbesar (%d) sehingga '
                .'dapat dipertimbangkan lebih dahulu.',
                $terbaik['nama'],
                $terbaik['selisih']
            );
        }

        // Langkah 3: kekurangan yang perlu ditinjau.
        if ($terbaik['poinKekurangan'] !== '') {
            $langkah[] = sprintf(
                'Kekurangan pada %s yang perlu ditinjau: %s.',
                $terbaik['nama'],
                $terbaik['poinKekurangan']
            );
        } else {
            $langkah[] = sprintf(
                'Tidak ada kekurangan yang tercatat pada %s.',
                $terbaik['nama']
            );
        }

        return $langkah;
    }

    /**
     * Menghitung jumlah poin pada teks multi-baris.
     */
    private static function hitungPoin(?string $teks): int
    {
        return count(static::poinTeks($teks));
    }

    /**
     * Mengambil poin pertama pada teks multi-baris.
     */
    private static function poinPertama(?string $teks): string
    {
        return static::poinTeks($teks)[0] ?? '';
    }

    /**
     * Memecah teks menjadi daftar poin yang tidak kosong.
     *
     * @return array<int, string>
     */
    private static function poinTeks(?string $teks): array
    {
        $poin = preg_split(
            '/\r\n|\n|\r/',
            (string) $teks
        ) ?: [];

        return array_values(array_filter(
            array_map('trim', $poin),
            fn (string $item): bool => $item !== ''
        ));
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(
            SesiDecisionSupport::class,
            'sesi_decision_id'
        );
    }
}
