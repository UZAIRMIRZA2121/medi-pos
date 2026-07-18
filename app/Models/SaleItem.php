<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SaleItem extends Model {
    protected $guarded = [];
    public function sale() { return $this->belongsTo(Sale::class); }
    public function medicine() { return $this->belongsTo(Medicine::class)->withTrashed(); }
}