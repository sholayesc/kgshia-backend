<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class Enrollee extends Authenticatable implements JWTSubject
{
    use HasFactory;

    protected $fillable = [
        'enrollee_id',
        'nin',
        'first_name',
        'last_name',
        'phone',
        'email',
        'date_of_birth',
        'gender',
        'address',
        'lga',
        'ministry',
        'institution',
        'type',          // civil_servant | tiship | informal_sector
        'status',        // pending_payment | active | suspended | expired
        'plan_id',
        'activated_at',
        'expires_at',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'activated_at'  => 'datetime',
        'expires_at'    => 'datetime',
    ];

    protected $hidden = [
        'nin',           // never expose NIN in API responses by default
        'password',
        'remember_token',
    ];

    // ── JWTSubject interface ──────────────────────────────────

    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [
            'enrollee_id' => $this->enrollee_id,
            'type'        => $this->type,
            'role'        => 'member',
        ];
    }

    // ── Relationships ─────────────────────────────────────────

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function beneficiaries()
    {
        return $this->hasMany(Beneficiary::class);
    }

    public function claims()
    {
        return $this->hasMany(Claim::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    // ── Scopes ───────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    // ── Helpers ──────────────────────────────────────────────

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function getDaysToExpiryAttribute(): ?int
    {
        if (!$this->expires_at) return null;
        return max(0, now()->diffInDays($this->expires_at, false));
    }
}
