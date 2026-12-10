<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class UrgentContact extends Model
{
    public const PATHWAY_URGENT = 'urgent';
    public const PATHWAY_INDEPENDENT = 'independent_union_complaint';

    protected $fillable = [
        'title',
        'office',
        'phone',
        'email',
        'location',
        'hours',
        'description',
        'pathway_type',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}
