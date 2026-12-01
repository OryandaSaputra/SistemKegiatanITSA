<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        if ($user->role === 'student') {
            $upcoming = Event::query()
                ->select(['id', 'applicant_id', 'event_name', 'event_date', 'event_location', 'stage'])
                ->whereIn('stage', Event::PUBLIC_STAGES)
                ->where('event_date', '>=', today()->toDateString())
                ->with([
                    'applicant:id,name,avatar',
                    'documents' => fn ($query) => $query->where('document_type', 'poster')->latest('id'),
                ])
                ->orderBy('event_date')
                ->limit(3)
                ->get();

            $history = Event::query()
                ->select(['id', 'applicant_id', 'event_name', 'event_date', 'event_location', 'submission_date', 'stage'])
                ->where('applicant_id', $user->id)
                ->latest('submission_date')
                ->limit(6)
                ->get();

            return view('student.dashboard', compact('upcoming', 'history'));
        }

        $role = $user->role;

        // One aggregate query replaces two independent pending-count queries.
        $approvalStats = DB::table('event_approvals as approvals')
            ->join('events', 'events.id', '=', 'approvals.event_id')
            ->where('approvals.reviewer_role', $role)
            ->selectRaw("SUM(CASE WHEN approvals.document_stage = 'proposal' AND approvals.decision = 'pending' AND events.stage = 'proposal_review' THEN 1 ELSE 0 END) AS proposal_pending")
            ->selectRaw("SUM(CASE WHEN approvals.document_stage = 'lpj' AND approvals.decision = 'pending' AND events.stage = 'lpj_review' THEN 1 ELSE 0 END) AS lpj_pending")
            ->first();

        // One aggregate query replaces five separate event count queries.
        $eventStats = DB::table('events')
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("SUM(CASE WHEN stage = 'proposal_revision' THEN 1 ELSE 0 END) AS proposal_revision")
            ->selectRaw("SUM(CASE WHEN stage = 'lpj_revision' THEN 1 ELSE 0 END) AS lpj_revision")
            ->selectRaw("SUM(CASE WHEN stage = 'completed' THEN 1 ELSE 0 END) AS completed")
            ->selectRaw("SUM(CASE WHEN stage = 'rejected' THEN 1 ELSE 0 END) AS rejected")
            ->first();

        $stats = [
            'proposal_pending' => (int) ($approvalStats->proposal_pending ?? 0),
            'lpj_pending' => (int) ($approvalStats->lpj_pending ?? 0),
            'proposal_revision' => (int) ($eventStats->proposal_revision ?? 0),
            'lpj_revision' => (int) ($eventStats->lpj_revision ?? 0),
            'completed' => (int) ($eventStats->completed ?? 0),
            'rejected' => (int) ($eventStats->rejected ?? 0),
            'total' => (int) ($eventStats->total ?? 0),
        ];

        $recent = Event::query()
            ->with('applicant:id,name')
            ->latest('submission_date')
            ->limit(6)
            ->get();

        return view($role . '.dashboard', compact('stats', 'recent'));
    }
}
