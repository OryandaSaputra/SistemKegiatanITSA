<?php

namespace App\Http\Controllers;

use App\Models\AdminAccessRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminAccessRequestController extends Controller
{
    public function index()
    {
        $requests = AdminAccessRequest::query()
            ->with('user:id,name,email,username')
            ->latest('created_at')
            ->paginate(15);

        return view('kaprodi.admin-requests.index', compact('requests'));
    }

    public function approve(AdminAccessRequest $adminAccessRequest)
    {
        DB::transaction(function () use ($adminAccessRequest): void {
            $lockedRequest = AdminAccessRequest::query()
                ->whereKey($adminAccessRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($lockedRequest->status === 'pending', 409, 'Permohonan ini sudah diproses.');

            $lockedRequest->user()->lockForUpdate()->firstOrFail()->update(['status' => 'active']);
            $lockedRequest->update([
                'status' => 'approved',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);
        }, 3);

        return back()->with('success', 'Permohonan akses Admin telah disetujui.');
    }

    public function reject(Request $request, AdminAccessRequest $adminAccessRequest)
    {
        $data = $request->validate(['review_note' => ['nullable', 'string', 'max:500']]);

        DB::transaction(function () use ($adminAccessRequest, $data): void {
            $lockedRequest = AdminAccessRequest::query()
                ->whereKey($adminAccessRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($lockedRequest->status === 'pending', 409, 'Permohonan ini sudah diproses.');

            $lockedRequest->user()->lockForUpdate()->firstOrFail()->update(['status' => 'rejected']);
            $lockedRequest->update([
                'status' => 'rejected',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'review_note' => $data['review_note'] ?? null,
            ]);
        }, 3);

        return back()->with('success', 'Permohonan akses Admin ditolak.');
    }
}
