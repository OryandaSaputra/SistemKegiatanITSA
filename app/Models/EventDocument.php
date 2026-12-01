<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventDocument extends Model
{
    protected $fillable = [
        'event_id',
        'uploaded_by',
        'document_type',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size',
        'cycle',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'cycle' => 'integer',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getHumanSizeAttribute(): string
    {
        $bytes = (int) $this->size;

        if ($bytes >= 1_048_576) {
            return number_format($bytes / 1_048_576, 1) . ' MB';
        }

        return number_format($bytes / 1_024, 0) . ' KB';
    }
}
