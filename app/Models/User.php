<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id',
        'name',
        'email',
        'phone',
        'password',
        'type',
        'package_id',
        'parent_id',
        'profile_image',
        'payout_method',
        'payout_account_name',
        'payout_account_number',
        'payout_bank_name',
        'google_id',
        'google_token',
        'google_refresh_token',
        'sync_access',
        'allow_whatsapp_config',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'sync_access' => 'boolean',
            'allow_whatsapp_config' => 'boolean',
        ];
    }

    public function businessSetting()
    {
        return $this->hasOne(\App\Models\BusinessSetting::class, 'user_id');
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function parent()
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }
}
