<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Live server: a license request sent from a client PC's activation page. */
class LicenseRequest extends Model
{
    protected $guarded = [];

    protected $hidden = ['token_hash'];

    protected $casts = [
        'decided_at' => 'datetime',
    ];

    public function issuedLicense()
    {
        return $this->belongsTo(IssuedLicense::class);
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}
