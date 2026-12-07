<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrintSetting extends Model
{
    use \App\Traits\BelongsToStore;
    
    protected $guarded = [];

    // Store identity is encrypted with the license runtime key (see SettingsVault).
    protected $casts = [
        'name' => \App\Services\License\LicensedString::class,
        'desc' => \App\Services\License\LicensedString::class,
        'address' => \App\Services\License\LicensedString::class,
        'footer' => \App\Services\License\LicensedString::class,
    ];
}
