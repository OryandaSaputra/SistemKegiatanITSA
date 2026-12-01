<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventApproval;
use App\Models\EventStatusHistory;
use Illuminate\Support\Facades\DB;

class EventWorkflowService
{
    public function startCycle(Event $event, string $documentStage, int $cycle): void
    {
        foreach (['admin', 'kaprodi'] as $role) {
            EventApproval::create([
                'event_id' => $event->id,
                'document_stage' => $documentStage,
                'reviewer_role' => $role,
                'cycle' => $cycle,
                'decision' => 'pending',
            ]);
        }
    }

    /**
     * Recalculate the workflow while holding a row lock on the event. This
     * serializes simultaneous Admin/Kaprodi decisions for the same event.
     */
    public function refreshStage(Event $event, string $documentStage, int $cycle, ?int $actorId = null): void
    {
        DB::transaction(function () use ($event, $documentStage, $cycle, $actorId): void {
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            $approvals = $lockedEvent->approvals()
                ->where('document_stage', $documentStage)
                ->where('cycle', $cycle)
                ->lockForUpdate()
                ->get();

            $decisions = $approvals->pluck('decision');

            if ($decisions->contains('rejected')) {
                $next = 'rejected';
            } elseif ($decisions->contains('revision')) {
                $next = $documentStage === 'proposal' ? 'proposal_revision' : 'lpj_revision';
            } elseif ($approvals->count() === 2 && $decisions->every(fn ($value) => $value === 'approved')) {
                $next = $documentStage === 'proposal' ? 'final_proposal' : 'completed';
            } else {
                $next = $documentStage === 'proposal' ? 'proposal_review' : 'lpj_review';
            }

            $previous = $lockedEvent->stage;
            if ($previous === $next) {
                return;
            }

            $lockedEvent->update(['stage' => $next]);

            EventStatusHistory::create([
                'event_id' => $lockedEvent->id,
                'actor_id' => $actorId,
                'from_stage' => $previous,
                'to_stage' => $next,
                'action' => 'approval_updated',
                'notes' => 'Perubahan status setelah pemeriksaan ' . ($documentStage === 'proposal' ? 'proposal' : 'LPJ') . '.',
                'created_at' => now(),
            ]);
        }, 3);
    }

    public function record(Event $event, string $toStage, string $action, ?string $notes = null, ?int $actorId = null): void
    {
        DB::transaction(function () use ($event, $toStage, $action, $notes, $actorId): void {
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            $previous = $lockedEvent->stage;

            EventStatusHistory::create([
                'event_id' => $lockedEvent->id,
                'actor_id' => $actorId,
                'from_stage' => $previous,
                'to_stage' => $toStage,
                'action' => $action,
                'notes' => $notes,
                'created_at' => now(),
            ]);

            $lockedEvent->update(['stage' => $toStage]);
        }, 3);
    }
}
