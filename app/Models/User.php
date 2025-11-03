<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Tymon\JWTAuth\Contracts\JWTSubject;
use App\Models\UserInterest;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'profession',
        'specialization',
        'phone',
        'country',
        'heard_about',
        'subscribed_newsletter',
        'verified_at',
        'verification_token'
    ];

    /**
     * The attributes that should be hidden for arrays or JSON.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be type cast.
     */
    protected $casts = [
        'subscribed_newsletter' => 'boolean',
    ];

    /**
     * Get the interests associated with the user.
     */
    public function interests()
    {
        return $this->hasOne(UserInterest::class);
    }

    /**
     * JWT identifier.
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * JWT custom claims.
     */
    public function getJWTCustomClaims(): array
    {
        return [];
    }
}
