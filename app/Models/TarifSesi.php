<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class TarifSesi extends Model
{
    protected $table = 'tarif_sesi';
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['tarif_normal' => 'decimal:2'];
}
