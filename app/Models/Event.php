<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    public const PUBLIC_STAGES = ['final_proposal', 'lpj_upload', 'lpj_review', 'lpj_revision', 'completed'];

    public const STAGES = [
        'proposal_review',
        'proposal_revision',
        'final_proposal',
        'lpj_upload',
        'lpj_review',
        'lpj_revision',
        'completed',
        'rejected',
    ];

    protected $fillable = [
        'legacy_id',
        'applicant_id',
        'event_name',
        'event_description',
        'event_date',
        'event_location',
        'submission_date',
        'stage',
        'proposal_cycle',
        'lpj_cycle',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'submission_date' => 'date',
            'proposal_cycle' => 'integer',
            'lpj_cycle' => 'integer',
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applicant_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(EventDocument::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(EventApproval::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(EventStatusHistory::class)->latest();
    }

    public function latestDocument(string $type): ?EventDocument
    {
        if ($this->relationLoaded('documents')) {
            return $this->getRelation('documents')
                ->where('document_type', $type)
                ->sortByDesc('id')
                ->first();
        }

        return $this->documents()
            ->where('document_type', $type)
            ->latest('id')
            ->first();
    }

    public function currentCycle(string $documentStage): int
    {
        return $documentStage === 'proposal'
            ? (int) $this->proposal_cycle
            : (int) $this->lpj_cycle;
    }

    public function getStageLabelAttribute(): string
    {
        return match ($this->stage) {
            'proposal_review' => 'Menunggu Review Proposal',
            'proposal_revision' => 'Revisi Proposal',
            'final_proposal' => 'Menunggu Proposal Final',
            'lpj_upload' => 'Menunggu Unggah LPJ',
            'lpj_review' => 'Menunggu Review LPJ',
            'lpj_revision' => 'Revisi LPJ',
            'completed' => 'Selesai',
            'rejected' => 'Ditolak',
            default => ucfirst(str_replace('_', ' ', (string) $this->stage)),
        };
    }
}
