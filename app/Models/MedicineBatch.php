<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MedicineBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'medicine_id',
        'batch_number',
        'expiry_date',
        'quantity',
        'status',
        'purchase_price',
        'sale_price',
        'pack_purchase_price',
        'pack_sale_price',
        'purchase_order_item_id',
    ];

    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }
}
