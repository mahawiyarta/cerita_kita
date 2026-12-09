<?php

// Dikerjakan untuk: UC-5.1 Decision & Crisis Support

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class SesiDecisionSupport extends Model
{
    /**
     * Status awal sesi Decision Support.
     * Nilai lain ('selesai', 'dibatalkan') hanya dipakai bila
     * alurnya memang diatur secara eksplisit.
     */
    public const STATUS_AKTIF = 'aktif';

    protected $table = 'sesi_decision_support';

    protected $primaryKey = 'id';

    protected $fillable = [
        'akun_id',
        'kategori_id',
        'status',
    ];

    /**
     * Membuat sesi Decision Support baru untuk pengguna.
     * Sesuai operasi create(userId) pada Sequence Diagram UC-5.1.
     */
    public static function buatSesi(
        int $akunId,
        ?int $kategoriId = null
    ): self {
        return static::query()->create([
            'akun_id' => $akunId,
            'kategori_id' => $kategoriId,
            'status' => self::STATUS_AKTIF,
        ]);
    }

    /**
     * Mencari sesi berdasarkan id.
     * Sesuai operasi findById(id) pada Sequence Diagram UC-5.2.
     */
    public static function findById(int $sesiId): ?self
    {
        return static::query()
            ->whereKey($sesiId)
            ->first();
    }

    /**
     * Mencari sesi milik pengguna tertentu.
     */
    public static function cariMilikAkun(
        int $akunId,
        int $sesiId
    ): ?self {
        return static::query()
            ->where('akun_id', $akunId)
            ->whereKey($sesiId)
            ->first();
    }

    /**
     * Mengambil sesi aktif terakhir milik pengguna.
     */
    public static function sesiAktifTerakhir(
        int $akunId
    ): ?self {
        return static::query()
            ->where('akun_id', $akunId)
            ->where('status', self::STATUS_AKTIF)
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Mengambil opsi pertimbangan sesi secara berurutan.
     */
    public function daftarOpsi(): Collection
    {
        return $this->opsiPertimbangan()
            ->orderBy('urutan')
            ->get();
    }

    /**
     * Mengambil rekomendasi langkah sesi secara berurutan.
     * Dipakai pada Decision 4 (Rencana Tindakan).
     */
    public function daftarRekomendasi(): Collection
    {
        return $this->rekomendasiLangkah()
            ->orderBy('urutan')
            ->get();
    }

    public function akun(): BelongsTo
    {
        return $this->belongsTo(
            AkunPengguna::class,
            'akun_id'
        );
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(
            KategoriKeputusan::class,
            'kategori_id'
        );
    }

    public function opsiPertimbangan(): HasMany
    {
        return $this->hasMany(
            OpsiPertimbangan::class,
            'sesi_decision_id'
        );
    }

    public function rekomendasiLangkah(): HasMany
    {
        return $this->hasMany(
            RekomendasiLangkah::class,
            'sesi_decision_id'
        );
    }
}
