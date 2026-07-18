<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MedicineReturn extends Model
{
    use HasFactory, \App\Traits\BelongsToStore;

    protected $fillable = [
        'user_id',
        'supplier_id',
        'medicine_id',
        'quantity',
        'return_amount',
        'status',
        'reason',
        'notes',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function medicine()
    {
        return $this->belongsTo(Medicine::class)->withTrashed();
    }
}
