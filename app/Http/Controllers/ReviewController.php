<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventApproval;
use App\Services\EventWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    public function __construct(private readonly EventWorkflowService $workflow)
    {
    }

    public function proposalQueue()
    {
        return $this->queue('proposal');
    }

    public function lpjQueue()
    {
        return $this->queue('lpj');
    }

    public function showProposal(Event $event)
    {
        abort_unless($event->stage === 'proposal_review', 404);

        return $this->reviewView($event, 'proposal');
    }

    public function showLpj(Event $event)
    {
        abort_unless($event->stage === 'lpj_review', 404);

        return $this->reviewView($event, 'lpj');
    }

    public function decideProposal(Request $request, Event $event)
    {
        return $this->decide($request, $event, 'proposal');
    }

    public function decideLpj(Request $request, Event $event)
    {
        return $this->decide($request, $event, 'lpj');
    }

    public function history()
    {
        $events = Event::query()
            ->with('applicant:id,name')
            ->latest('submission_date')
            ->paginate(15);

        return view('review.history', compact('events'));
    }

    public function historyShow(Event $event)
    {
        $event->load(['applicant.studentProfile', 'documents', 'approvals.reviewer', 'statusHistories.actor']);

        return view('review.history-show', compact('event'));
    }

    private function queue(string $documentStage)
    {
        $role = auth()->user()->role;
        $stage = $documentStage === 'proposal' ? 'proposal_review' : 'lpj_review';
        $cycleColumn = $documentStage === 'proposal' ? 'events.proposal_cycle' : 'events.lpj_cycle';

        $events = Event::query()
            ->select(['events.id', 'events.applicant_id', 'events.event_name', 'events.submission_date', 'events.stage', 'events.proposal_cycle', 'events.lpj_cycle'])
            ->with('applicant:id,name')
            ->where('events.stage', $stage)
            ->whereHas('approvals', function ($query) use ($documentStage, $role, $cycleColumn): void {
                $query->where('document_stage', $documentStage)
                    ->where('reviewer_role', $role)
                    ->where('decision', 'pending')
                    ->whereColumn('cycle', $cycleColumn);
            })
            ->latest('events.submission_date')
            ->paginate(12);

        $title = $documentStage === 'proposal' ? 'Daftar Pengajuan Proposal' : 'Daftar Pengajuan LPJ';

        return view('review.index', compact('events', 'title', 'documentStage'));
    }

    private function reviewView(Event $event, string $documentStage)
    {
        $role = auth()->user()->role;
        $cycle = $event->currentCycle($documentStage);

        $event->load([
            'applicant.studentProfile',
            'documents',
            'approvals' => fn ($query) => $query
                ->where('document_stage', $documentStage)
                ->where('cycle', $cycle)
                ->with('reviewer'),
        ]);

        $comments = $event->approvals;
        $approval = $comments->firstWhere('reviewer_role', $role);
        abort_unless($approval, 404);

        return view('review.show', compact('event', 'documentStage', 'approval', 'comments'));
    }

    private function decide(Request $request, Event $event, string $documentStage)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,revision,rejected'],
            'comment' => ['nullable', 'string', 'max:2000', $request->input('decision') === 'approved' ? 'nullable' : 'required'],
        ]);

        $role = auth()->user()->role;
        $expectedStage = $documentStage === 'proposal' ? 'proposal_review' : 'lpj_review';

        DB::transaction(function () use ($event, $documentStage, $data, $role, $expectedStage): void {
            // Lock the event first so two reviewers cannot race while recalculating its stage.
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedEvent->stage === $expectedStage, 409, 'Status pengajuan telah berubah. Muat ulang halaman.');

            $cycle = $lockedEvent->currentCycle($documentStage);
            $approval = EventApproval::query()
                ->where('event_id', $lockedEvent->id)
                ->where('document_stage', $documentStage)
                ->where('reviewer_role', $role)
                ->where('cycle', $cycle)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($approval->decision === 'pending', 409, 'Pemeriksaan Anda sudah dikirim.');

            $approval->update([
                'decision' => $data['decision'],
                'comment' => $data['comment'] ?? null,
                'reviewer_id' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            $this->workflow->refreshStage($lockedEvent, $documentStage, $cycle, auth()->id());
        }, 3);

        $route = $role === 'admin' ? 'admin' : 'kaprodi';
        $queue = $documentStage === 'proposal' ? 'proposals.index' : 'lpj.index';

        return redirect()->route($route . '.' . $queue)
            ->with('success', 'Keputusan pemeriksaan berhasil disimpan.');
    }
}
