<?php

namespace App\Models;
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
    protected $casts = [
        'mahasiswa_terverifikasi' => 'boolean',
    ];
    public function getAuthPasswordName()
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
    public function psikolog(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(
            Psikolog::class,
            'akun_id',
            'id'
        );
    }
}