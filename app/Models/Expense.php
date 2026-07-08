<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $fillable = [
        'store_id',
        'shift_id',
        'name',
        'amount',
        'desc',
        'img',
        'status',
        'paid_at'
    ];

    protected $casts = [
        'paid_at' => 'datetime',
    ];

    public function store()
    {
        return $this->belongsTo(\App\Models\User::class, 'store_id');
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function getCreatorNameAttribute()
    {
        if ($this->shift && $this->shift->staff) {
            return $this->shift->staff->name;
        }
        return $this->store->name ?? 'Store Owner';
    }
}
