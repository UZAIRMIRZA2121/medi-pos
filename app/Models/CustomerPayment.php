<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerPayment extends Model
{

    protected $guarded = [];
    public function customer() { return $this->belongsTo(Customer::class); }
    public function shift() { return $this->belongsTo(Shift::class); }
}
