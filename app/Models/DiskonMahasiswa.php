<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DiskonMahasiswa extends Model
{
    protected $table = 'diskon_mahasiswa';
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['aktif' => 'boolean', 'nilai' => 'decimal:2'];
}
