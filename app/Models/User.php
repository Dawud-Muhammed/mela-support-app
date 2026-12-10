<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_UNION_LEAD = 'union_lead';
    public const ROLE_UNION_REVIEWER = 'union_reviewer';
    public const ROLE_INDEPENDENT_OVERSIGHT = 'independent_oversight';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'title',
        'phone',
        'can_view_sensitive',
        'is_active',
        'invite_token_hash',
        'invite_expires_at',
        'activated_at',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'invite_token_hash',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'invite_expires_at' => 'datetime',
            'activated_at' => 'datetime',
            'can_view_sensitive' => 'boolean',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function assignedCases(): HasMany
    {
        return $this->hasMany(CampusCase::class, 'assigned_to');
    }

    public function isUnionLead(): bool
    {
        return $this->role === self::ROLE_UNION_LEAD;
    }

    public function isUnionStaff(): bool
    {
        return in_array($this->role, [self::ROLE_UNION_LEAD, self::ROLE_UNION_REVIEWER], true);
    }

    public function isIndependentOversight(): bool
    {
        return $this->role === self::ROLE_INDEPENDENT_OVERSIGHT;
    }

    public function canViewSensitiveCases(): bool
    {
        return $this->isUnionLead() || $this->can_view_sensitive || $this->isIndependentOversight();
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_UNION_LEAD => 'Union Lead',
            self::ROLE_UNION_REVIEWER => 'Union Reviewer',
            self::ROLE_INDEPENDENT_OVERSIGHT => 'Independent Oversight',
            default => ucfirst(str_replace('_', ' ', (string) $this->role)),
        };
    }
}
