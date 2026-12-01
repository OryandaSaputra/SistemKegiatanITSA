<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventApproval extends Model
{
    protected $fillable = [
        'event_id',
        'document_stage',
        'reviewer_role',
        'cycle',
        'decision',
        'comment',
        'reviewer_id',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'cycle' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function getDecisionLabelAttribute(): string
    {
        return match ($this->decision) {
            'approved' => 'Diterima',
            'revision' => 'Perlu Revisi',
            'rejected' => 'Ditolak',
            default => 'Menunggu',
        };
    }
}
