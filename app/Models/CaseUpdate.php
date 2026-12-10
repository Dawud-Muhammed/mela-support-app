<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaseUpdate extends Model
{
    protected $fillable = [
        'campus_case_id',
        'user_id',
        'author_role',
        'is_internal',
        'status_from',
        'status_to',
        'body',
    ];

    protected function casts(): array
    {
        return [
            'is_internal' => 'boolean',
        ];
    }

    public function campusCase(): BelongsTo
    {
        return $this->belongsTo(CampusCase::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
