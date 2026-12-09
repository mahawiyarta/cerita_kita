<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
class AkunPengguna extends Authenticatable
{
    protected $table = 'akun_pengguna';
    public $timestamps = false;
    protected $authPasswordName = 'password_hash';
    protected $rememberTokenName = '';
    protected $fillable = ['nama', 'email', 'password_hash', 'peran', 'mahasiswa_terverifikasi'];
    protected $hidden = ['password_hash'];
    protected $casts = ['mahasiswa_terverifikasi' => 'boolean'];
}
