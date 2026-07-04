<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Customer extends Model {
    use \App\Traits\BelongsToStore;
    protected $guarded = [];
    public function sales() { return $this->hasMany(Sale::class); }
    public function ledgers() { return $this->hasMany(CustomerLedger::class); }
    public function payments() { return $this->hasMany(CustomerPayment::class); }

    public function getBalanceAttribute() {
        $lastLedger = $this->ledgers()->orderBy('id', 'desc')->first();
        return $lastLedger ? $lastLedger->balance : 0;
    }
}