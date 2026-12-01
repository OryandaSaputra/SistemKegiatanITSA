<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventDocument;
use App\Models\EventStatusHistory;
use App\Services\EventWorkflowService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class StudentEventController extends Controller
{
    public function __construct(private readonly EventWorkflowService $workflow)
    {
    }

    public function submissions()
    {
        $events = Event::query()
            ->where('applicant_id', auth()->id())
            ->whereNotIn('stage', ['completed', 'rejected'])
            ->latest('submission_date')
            ->paginate(10);

        return view('student.submissions.index', compact('events'));
    }

    public function create()
    {
        return view('student.events.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'event_name' => ['required', 'string', 'max:150'],
            'event_description' => ['required', 'string', 'max:5000'],
            'event_date' => ['required', 'date'],
            'event_location' => ['required', 'string', 'max:180'],
            'poster' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'proposal' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $event = $this->transactionWithFileCleanup(function (array &$storedFiles) use ($request, $data): Event {
            $event = Event::create([
                'applicant_id' => auth()->id(),
                'event_name' => $data['event_name'],
                'event_description' => $data['event_description'],
                'event_date' => $data['event_date'],
                'event_location' => $data['event_location'],
                'submission_date' => today(),
                'stage' => 'proposal_review',
                'proposal_cycle' => 1,
                'lpj_cycle' => 0,
            ]);

            $this->saveDocument($event, $request->file('poster'), 'poster', 'public', 1, $storedFiles);
            $this->saveDocument($event, $request->file('proposal'), 'proposal_initial', 'local', 1, $storedFiles);
            $this->workflow->startCycle($event, 'proposal', 1);

            EventStatusHistory::create([
                'event_id' => $event->id,
                'actor_id' => auth()->id(),
                'from_stage' => null,
                'to_stage' => 'proposal_review',
                'action' => 'proposal_submitted',
                'notes' => 'Pengajuan proposal awal dikirim.',
                'created_at' => now(),
            ]);

            return $event;
        });

        return redirect()->route('student.events.show', $event)
            ->with('success', 'Pengajuan kegiatan berhasil dikirim dan menunggu pemeriksaan Admin serta Kaprodi.');
    }

    public function show(Event $event)
    {
        $this->authorizeOwner($event);
        $event->load(['documents', 'approvals.reviewer', 'statusHistories.actor']);

        return view('student.events.show', compact('event'));
    }

    public function finalProposalForm(Event $event)
    {
        $this->authorizeOwner($event);
        abort_unless($event->stage === 'final_proposal', 403, 'Proposal final belum dapat diunggah.');
        $event->load('documents');

        return view('student.events.final-proposal', compact('event'));
    }

    public function storeFinalProposal(Request $request, Event $event)
    {
        $this->authorizeOwner($event);
        $request->validate(['filePs' => ['required', 'file', 'mimes:pdf', 'max:10240']]);

        $this->transactionWithFileCleanup(function (array &$storedFiles) use ($request, $event): void {
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedEvent->applicant_id === auth()->id(), 403);
            abort_unless($lockedEvent->stage === 'final_proposal', 409, 'Tahap pengajuan telah berubah. Muat ulang halaman.');

            $this->saveDocument($lockedEvent, $request->file('filePs'), 'proposal_final', 'local', $lockedEvent->proposal_cycle, $storedFiles);
            $this->workflow->record(
                $lockedEvent,
                'lpj_upload',
                'final_proposal_uploaded',
                'Proposal final bertanda tangan telah diunggah.',
                auth()->id()
            );
        });

        return redirect()->route('student.events.lpj.create', $event)
            ->with('success', 'Proposal final berhasil diunggah. Silakan unggah LPJ setelah kegiatan dilaksanakan.');
    }

    public function lpjForm(Event $event)
    {
        $this->authorizeOwner($event);
        abort_unless(in_array($event->stage, ['lpj_upload', 'lpj_revision'], true), 403, 'LPJ belum dapat diunggah pada tahap ini.');
        $event->load(['documents', 'approvals.reviewer']);

        return view('student.events.lpj', compact('event'));
    }

    public function storeLpj(Request $request, Event $event)
    {
        $this->authorizeOwner($event);
        $request->validate(['filePs' => ['required', 'file', 'mimes:pdf', 'max:10240']]);

        $this->transactionWithFileCleanup(function (array &$storedFiles) use ($request, $event): void {
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedEvent->applicant_id === auth()->id(), 403);
            abort_unless(in_array($lockedEvent->stage, ['lpj_upload', 'lpj_revision'], true), 409, 'Tahap pengajuan telah berubah. Muat ulang halaman.');

            $fromStage = $lockedEvent->stage;
            $cycle = (int) $lockedEvent->lpj_cycle + 1;

            $this->saveDocument($lockedEvent, $request->file('filePs'), 'lpj', 'local', $cycle, $storedFiles);
            $lockedEvent->update(['lpj_cycle' => $cycle, 'stage' => 'lpj_review']);
            $this->workflow->startCycle($lockedEvent, 'lpj', $cycle);

            EventStatusHistory::create([
                'event_id' => $lockedEvent->id,
                'actor_id' => auth()->id(),
                'from_stage' => $fromStage,
                'to_stage' => 'lpj_review',
                'action' => 'lpj_submitted',
                'notes' => 'Dokumen LPJ dikirim untuk pemeriksaan.',
                'created_at' => now(),
            ]);
        });

        return redirect()->route('student.events.show', $event)
            ->with('success', 'LPJ berhasil dikirim untuk diperiksa Admin dan Kaprodi.');
    }

    public function revisionForm(Event $event)
    {
        $this->authorizeOwner($event);
        abort_unless($event->stage === 'proposal_revision', 403, 'Pengajuan ini tidak sedang menunggu revisi proposal.');
        $event->load(['documents', 'approvals.reviewer']);
        $comments = $event->approvals()
            ->where('document_stage', 'proposal')
            ->where('cycle', $event->proposal_cycle)
            ->get();

        return view('student.events.revision', compact('event', 'comments'));
    }

    public function updateRevision(Request $request, Event $event)
    {
        $this->authorizeOwner($event);
        $data = $request->validate([
            'event_name' => ['required', 'string', 'max:150'],
            'event_description' => ['required', 'string', 'max:5000'],
            'event_date' => ['required', 'date'],
            'event_location' => ['required', 'string', 'max:180'],
            'poster' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'proposal' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $this->transactionWithFileCleanup(function (array &$storedFiles) use ($request, $event, $data): void {
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedEvent->applicant_id === auth()->id(), 403);
            abort_unless($lockedEvent->stage === 'proposal_revision', 409, 'Tahap revisi telah berubah. Muat ulang halaman.');

            $cycle = (int) $lockedEvent->proposal_cycle + 1;
            $lockedEvent->update([
                'event_name' => $data['event_name'],
                'event_description' => $data['event_description'],
                'event_date' => $data['event_date'],
                'event_location' => $data['event_location'],
                'proposal_cycle' => $cycle,
                'stage' => 'proposal_review',
            ]);

            $this->saveDocument($lockedEvent, $request->file('poster'), 'poster', 'public', $cycle, $storedFiles);
            $this->saveDocument($lockedEvent, $request->file('proposal'), 'proposal_initial', 'local', $cycle, $storedFiles);
            $this->workflow->startCycle($lockedEvent, 'proposal', $cycle);

            EventStatusHistory::create([
                'event_id' => $lockedEvent->id,
                'actor_id' => auth()->id(),
                'from_stage' => 'proposal_revision',
                'to_stage' => 'proposal_review',
                'action' => 'proposal_resubmitted',
                'notes' => 'Proposal dan poster hasil revisi dikirim kembali.',
                'created_at' => now(),
            ]);
        });

        return redirect()->route('student.events.show', $event)
            ->with('success', 'Revisi proposal berhasil dikirim kembali untuk pemeriksaan.');
    }

    public function history()
    {
        $events = Event::query()
            ->where('applicant_id', auth()->id())
            ->latest('submission_date')
            ->paginate(12);

        return view('student.history.index', compact('events'));
    }

    public function historyShow(Event $event)
    {
        $this->authorizeOwner($event);
        $event->load(['documents', 'approvals.reviewer', 'statusHistories.actor', 'applicant']);

        return view('student.history.show', compact('event'));
    }

    private function saveDocument(
        Event $event,
        UploadedFile $file,
        string $type,
        string $disk,
        int $cycle,
        array &$storedFiles
    ): EventDocument {
        $directory = "events/{$event->id}/{$type}";
        $path = $file->store($directory, $disk);

        if (! $path) {
            throw new \RuntimeException('Dokumen gagal disimpan ke storage.');
        }

        $storedFiles[] = [$disk, $path];

        return EventDocument::create([
            'event_id' => $event->id,
            'uploaded_by' => auth()->id(),
            'document_type' => $type,
            'disk' => $disk,
            'path' => $path,
            'original_name' => basename($file->getClientOriginalName()),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'cycle' => $cycle,
        ]);
    }

    /** Roll back uploaded files if the related database transaction fails. */
    private function transactionWithFileCleanup(Closure $callback): mixed
    {
        $storedFiles = [];

        try {
            return DB::transaction(function () use ($callback, &$storedFiles) {
                return $callback($storedFiles);
            }, 3);
        } catch (Throwable $exception) {
            foreach ($storedFiles as [$disk, $path]) {
                Storage::disk($disk)->delete($path);
            }

            throw $exception;
        }
    }

    private function authorizeOwner(Event $event): void
    {
        abort_unless($event->applicant_id === auth()->id(), 403, 'Anda tidak memiliki akses ke kegiatan ini.');
    }
}
