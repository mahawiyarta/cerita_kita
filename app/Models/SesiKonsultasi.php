<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SesiKonsultasi extends Model
{
    protected $table = 'sesi_konsultasi';
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['batas_pembayaran' => 'datetime', 'batas_konfirmasi' => 'datetime', 'waktu_mulai' => 'datetime', 'waktu_selesai' => 'datetime'];
}
