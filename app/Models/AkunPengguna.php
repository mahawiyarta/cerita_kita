<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class AkunPengguna extends Authenticatable
{
    protected $table = 'akun_pengguna';

    protected $primaryKey = 'id';

    // Tabel akun_pengguna tidak memiliki created_at dan updated_at.
    public $timestamps = false;

    protected $fillable = [
        'nama',
        'email',
        'password_hash',
        'peran',
        'mahasiswa_terverifikasi',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'mahasiswa_terverifikasi' => 'boolean',
        ];
    }

    // Mengarahkan autentikasi Laravel ke kolom password_hash.
    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }
}