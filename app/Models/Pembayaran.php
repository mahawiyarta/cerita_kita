<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Pembayaran extends Model
{
    protected $table = 'pembayaran';
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['kedaluwarsa_at' => 'datetime', 'lunas_at' => 'datetime', 'total' => 'decimal:2'];
}
