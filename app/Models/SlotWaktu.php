<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SlotWaktu extends Model
{
    protected $table = 'slot_waktu';
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['ditahan_sampai' => 'datetime'];
}
