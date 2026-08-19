<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessSetting extends Model
{
    protected $fillable = [
        'user_id',
        'tax',
        'withholding_tax',
        'discount',
        'purchase_discount',
        'auto_print',
        'payment_qr_code',
        'fbr_enabled',
        'fbr_pos_id',
        'fbr_token',
        'fbr_mode',
        'day_opening',
        'day_closing',
        'time_opening',
        'time_closing',
        'whatsapp_enabled',
        'whatsapp_api_url',
        'whatsapp_instance_id',
        'whatsapp_access_token',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
