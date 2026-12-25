<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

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

    /** Address of the logo, or null when there is none or its file is missing. */
    public function getLogoUrlAttribute(): ?string
    {
        if (!$this->logo) {
            return null;
        }
        $path = preg_replace('#^/?storage/#', '', $this->logo);

        return Storage::disk('public')->exists($path) ? '/storage/' . $path : null;
    }
}
