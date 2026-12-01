<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventApproval;
use App\Models\User;
use App\Services\EventWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function event(): Event
    {
        $student = User::create([
            'name' => 'Mahasiswa ITSA',
            'email' => 'workflow.student@mahasiswa.pcr.ac.id',
            'role' => 'student',
            'status' => 'active',
        ]);

        return Event::create([
            'applicant_id' => $student->id,
            'event_name' => 'Uji Alur Kegiatan',
            'event_description' => 'Kegiatan untuk pengujian workflow.',
            'event_date' => today()->addDays(20),
            'event_location' => 'Kampus ITSA',
            'submission_date' => today(),
            'stage' => 'proposal_review',
            'proposal_cycle' => 1,
            'lpj_cycle' => 0,
        ]);
    }

    public function test_proposal_moves_forward_only_after_both_reviewers_approve(): void
    {
        $event = $this->event();
        foreach (['admin', 'kaprodi'] as $role) {
            EventApproval::create([
                'event_id' => $event->id,
                'document_stage' => 'proposal',
                'reviewer_role' => $role,
                'cycle' => 1,
                'decision' => 'pending',
            ]);
        }

        EventApproval::where('event_id', $event->id)->where('reviewer_role', 'admin')->update(['decision' => 'approved']);
        app(EventWorkflowService::class)->refreshStage($event, 'proposal', 1);
        $this->assertSame('proposal_review', $event->fresh()->stage);

        EventApproval::where('event_id', $event->id)->where('reviewer_role', 'kaprodi')->update(['decision' => 'approved']);
        app(EventWorkflowService::class)->refreshStage($event, 'proposal', 1);
        $this->assertSame('final_proposal', $event->fresh()->stage);
    }

    public function test_revision_from_either_reviewer_returns_event_to_revision_stage(): void
    {
        $event = $this->event();
        foreach (['admin' => 'approved', 'kaprodi' => 'revision'] as $role => $decision) {
            EventApproval::create([
                'event_id' => $event->id,
                'document_stage' => 'proposal',
                'reviewer_role' => $role,
                'cycle' => 1,
                'decision' => $decision,
            ]);
        }

        app(EventWorkflowService::class)->refreshStage($event, 'proposal', 1);
        $this->assertSame('proposal_revision', $event->fresh()->stage);
    }

    public function test_lpj_is_completed_only_after_both_reviewers_approve(): void
    {
        $event = $this->event();
        $event->update(['stage' => 'lpj_review', 'lpj_cycle' => 1]);
        foreach (['admin', 'kaprodi'] as $role) {
            EventApproval::create([
                'event_id' => $event->id,
                'document_stage' => 'lpj',
                'reviewer_role' => $role,
                'cycle' => 1,
                'decision' => 'approved',
            ]);
        }

        app(EventWorkflowService::class)->refreshStage($event, 'lpj', 1);
        $this->assertSame('completed', $event->fresh()->stage);
    }
}
