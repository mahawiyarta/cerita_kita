<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class AkunPengguna extends Authenticatable
{
    protected $table = 'akun_pengguna';

    protected $primaryKey = 'id';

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

    /**
     * Menggunakan password_hash sebagai kolom autentikasi.
     */
    public function getAuthPassword(): string
    {
        return (string) $this->password_hash;
    }
}
