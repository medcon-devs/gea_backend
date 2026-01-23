<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable;

    public const TYPE_ADMIN   = 0;
    public const TYPE_PATIENT = 1;
    public const TYPE_HCP     = 2;
    public const TYPE_DOCTOR  = 3;

    /** @var array<int, string> */
    public static array $ROLE_NAMES = [
        self::TYPE_ADMIN   => 'admin',
        self::TYPE_PATIENT => 'patient',
        self::TYPE_HCP     => 'hcp',
        self::TYPE_DOCTOR  => 'doctor',
    ];

    /**
     * Mass assignable attributes.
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
        'verification_token',
        'type',
    ];

    /**
     * Hidden for arrays/JSON.
     */
    protected $hidden = [
        'password',
        'remember_token',
        'verification_token',
    ];

    /**
     * Attribute casting.
     */
    protected $casts = [
        'subscribed_newsletter' => 'boolean',
        'type'                  => 'integer',
        'verified_at'           => 'datetime',
        'email_verified_at'     => 'datetime', // if you ever add this column
    ];

    /* =========================================================================
     |  Relationships
     |===========================================================================*/

    public function interests()
    {
        return $this->hasOne(UserInterest::class);
    }

    public function enrollments()
    {
        return $this->hasMany(UserCourse::class);
    }

    public function courses()
    {
        return $this->belongsToMany(Course::class, 'user_courses')
            ->withPivot(['status', 'enrolled_at', 'started_at', 'completed_at', 'bookmarked_at'])
            ->withTimestamps();
    }

    public function modules()
    {
        return $this->belongsToMany(Module::class, 'user_modules')
            ->withPivot(['status'])
            ->withTimestamps();
    }

    public function completedQuizes()
    {
        // table kept as 'user_completed_quizes'
        return $this->belongsToMany(Quiz::class, 'user_completed_quizes', 'user_id', 'quiz_id')
            ->withTimestamps();
    }

    /* =========================================================================
     |  Mutators / Accessors
     |===========================================================================*/

    public function setPasswordAttribute($value): void
    {
        if ($value && ( ! is_string($value) || Hash::needsRehash($value))) {
            $this->attributes['password'] = Hash::make($value);
        } else {
            $this->attributes['password'] = $value;
        }
    }

    public function setEmailAttribute($value): void
    {
        $this->attributes['email'] = is_string($value) ? mb_strtolower($value) : $value;
    }

    public function getRoleNameAttribute(): ?string
    {
        return self::$ROLE_NAMES[$this->type] ?? null;
    }

    /* =========================================================================
     |  Role helpers
     |===========================================================================*/

    public function isAdmin(): bool   { return (int)$this->type === self::TYPE_ADMIN; }
    public function isPatient(): bool { return (int)$this->type === self::TYPE_PATIENT; }
    public function isHcp(): bool     { return (int)$this->type === self::TYPE_HCP; }
    public function isDoctor(): bool  { return (int)$this->type === self::TYPE_DOCTOR; }

    /**
     * Can this user access a given dashboard? (admin|doctor|hcp|patient)
     * Uses config('roles') if present; otherwise falls back to your current rules.
     */
    public function canAccessDashboard(string $dashboard): bool
    {
        $cfgTypes = config('roles.types');
        $cfgDash  = config('roles.dashboards');

        if (is_array($cfgTypes) && is_array($cfgDash)) {
            $role = self::$ROLE_NAMES[$this->type] ?? null;
            return $role && in_array($role, $cfgDash[$dashboard] ?? [], true);
        }

        // Fallback to your described rules
        return match ($dashboard) {
            'admin'   => $this->isAdmin(),
            'doctor'  => $this->isDoctor(),
            'hcp'     => $this->isHcp() || $this->isDoctor(),
            'patient' => $this->isPatient() || $this->isHcp() || $this->isDoctor(),
            default   => false,
        };
    }

    /* =========================================================================
     |  Query scopes
     |===========================================================================*/

    public function scopeType($query, int $type)
    {
        return $query->where('type', $type);
    }

    public function scopeAdmins($q)   { return $q->where('type', self::TYPE_ADMIN); }
    public function scopePatients($q) { return $q->where('type', self::TYPE_PATIENT); }
    public function scopeHcps($q)     { return $q->where('type', self::TYPE_HCP); }
    public function scopeDoctors($q)  { return $q->where('type', self::TYPE_DOCTOR); }

    /* =========================================================================
     |  JWT
     |===========================================================================*/

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [
            'uid'  => $this->getKey(),
            'type' => (int) $this->type,
            'role' => $this->role_name, // accessor
        ];
    }
}
