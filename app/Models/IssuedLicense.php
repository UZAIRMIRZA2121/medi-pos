<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Live server: a license the server issued or knows about. */
class IssuedLicense extends Model
{
    protected $guarded = [];

    protected $hidden = ['license_text'];

    protected $casts = [
        'issued_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function request()
    {
        return $this->hasOne(LicenseRequest::class);
    }

    public function storeUser()
    {
        return $this->belongsTo(User::class, 'store_user_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
