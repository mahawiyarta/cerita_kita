<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class AkunPengguna extends Authenticatable
{
    protected $table = 'akun_pengguna';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $rememberTokenName = null;

    protected $fillable = [
        'nama',
        'email',
    ];

    protected $hidden = [
        'password_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mahasiswa_terverifikasi' => 'boolean',
        ];
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function isMahasiswa(): bool
    {
        return $this->peran === 'mahasiswa';
    }

    public function isPsikolog(): bool
    {
        return $this->peran === 'psikolog';
    }

    public function psikolog(): HasOne
    {
        return $this->hasOne(Psikolog::class, 'akun_id', 'id');
    }

    public function catatanMood(): HasMany
    {
        return $this->hasMany(CatatanMood::class, 'akun_id');
    }

    public function streakHarian(): HasMany
    {
        return $this->hasMany(StreakHarian::class, 'akun_id');
    }

    public function percakapan(): HasMany
    {
        return $this->hasMany(PercakapanAi::class, 'akun_id');
    }

    public function draftJurnal(): HasMany
    {
        return $this->hasMany(DraftJurnal::class, 'akun_id');
    }

    public function entriJurnal(): HasMany
    {
        return $this->hasMany(EntriJurnal::class, 'akun_id');
    }

    public function sesiPernapasan(): HasMany
    {
        return $this->hasMany(SesiPernapasan::class, 'akun_id');
    }

    public function sesiDecision(): HasMany
    {
        return $this->hasMany(SesiDecisionSupport::class, 'akun_id');
    }

    public function sesiKonsultasi(): HasMany
    {
        return $this->hasMany(SesiKonsultasi::class, 'akun_id');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'akun_id');
    }

    public function profil(): HasOne
    {
        return $this->hasOne(Profil::class, 'akun_id');
    }

    public function pengaturanPrivasi(): HasOne
    {
        return $this->hasOne(PengaturanPrivasi::class, 'akun_id');
    }
}
