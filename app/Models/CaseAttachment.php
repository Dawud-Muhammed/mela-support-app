<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaseAttachment extends Model
{
    protected $fillable = [
        'campus_case_id',
        'uploaded_by_type',
        'uploaded_by_user_id',
        'original_name',
        'storage_path',
        'mime_type',
        'media_kind',
        'size_bytes',
    ];

    public function campusCase(): BelongsTo
    {
        return $this->belongsTo(CampusCase::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    public function isImage(): bool
    {
        return $this->media_kind === 'image';
    }

    public function isVideo(): bool
    {
        return $this->media_kind === 'video';
    }

    public function formattedSize(): string
    {
        $bytes = (int) $this->size_bytes;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1).' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0).' KB';
        }

        return $bytes.' B';
    }
}
