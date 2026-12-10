<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Hash;

class CampusCase extends Model
{
    public const STATUS_NEW = 'new';
    public const STATUS_UNDER_REVIEW = 'under_review';
    public const STATUS_SENT_TO_OFFICE = 'sent_to_office';
    public const STATUS_WAITING_FOR_INFO = 'waiting_for_info';
    public const STATUS_RESOLVED = 'resolved';

    public const PATHWAY_UNION = 'union';
    public const PATHWAY_INDEPENDENT = 'independent';

    public const TELEGRAM_PENDING = 'pending';
    public const TELEGRAM_SENT = 'sent';
    public const TELEGRAM_FAILED = 'failed';
    public const TELEGRAM_NOT_APPLICABLE = 'not_applicable';

    public const STATUSES = [
        self::STATUS_NEW => 'New',
        self::STATUS_UNDER_REVIEW => 'Under review',
        self::STATUS_SENT_TO_OFFICE => 'Sent to office',
        self::STATUS_WAITING_FOR_INFO => 'Waiting for information',
        self::STATUS_RESOLVED => 'Resolved',
    ];

    protected $fillable = [
        'reference',
        'access_code_hash',
        'pathway',
        'category_id',
        'subject',
        'description',
        'incident_date',
        'location',
        'is_anonymous',
        'is_sensitive',
        'reporter_type',
        'reporter_name',
        'reporter_id_number',
        'reporter_department',
        'reporter_contact',
        'status',
        'assigned_to',
        'referred_office',
        'referred_contact',
        'referred_at',
        'next_follow_up_at',
        'resolution_summary',
        'resolved_at',
        'resolved_by',
        'telegram_status',
        'telegram_attempts',
        'telegram_last_error',
        'telegram_last_attempted_at',
        'telegram_sent_at',
    ];

    protected $hidden = [
        'access_code_hash',
    ];

    protected function casts(): array
    {
        return [
            'incident_date' => 'date',
            'is_anonymous' => 'boolean',
            'is_sensitive' => 'boolean',
            'referred_at' => 'datetime',
            'next_follow_up_at' => 'datetime',
            'resolved_at' => 'datetime',
            'telegram_last_attempted_at' => 'datetime',
            'telegram_sent_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function resolvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(CaseAttachment::class)->orderBy('created_at');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(CaseUpdate::class)->orderBy('created_at');
    }

    public function publicUpdates(): HasMany
    {
        return $this->hasMany(CaseUpdate::class)->where('is_internal', false)->orderBy('created_at');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function isFollowUpOverdue(): bool
    {
        return $this->status !== self::STATUS_RESOLVED
            && $this->next_follow_up_at !== null
            && $this->next_follow_up_at->isPast();
    }

    public function isFollowUpDueSoon(): bool
    {
        return $this->status !== self::STATUS_RESOLVED
            && $this->next_follow_up_at !== null
            && ! $this->next_follow_up_at->isPast()
            && $this->next_follow_up_at->lte(now()->addHours(24));
    }

    public function verifyAccessCode(string $rawCode): bool
    {
        $normalized = self::normalizeAccessCode($rawCode);
        if ($normalized === '') {
            return false;
        }

        return Hash::check($normalized, $this->access_code_hash);
    }

    public static function normalizeAccessCode(string $rawCode): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $rawCode) ?? '');
    }

    public static function generateUniqueReference(): string
    {
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        do {
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $reference = 'BIT-'.now()->format('ym').'-'.$suffix;
        } while (self::where('reference', $reference)->exists());

        return $reference;
    }

    /**
     * @return array{formatted: string, normalized: string, hash: string}
     */
    public static function generateAccessCode(): array
    {
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $chars = '';
        for ($i = 0; $i < 12; $i++) {
            $chars .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        $formatted = implode('-', str_split($chars, 4));

        return [
            'formatted' => $formatted,
            'normalized' => $chars,
            'hash' => Hash::make($chars),
        ];
    }
}
