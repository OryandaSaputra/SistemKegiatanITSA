<?php

namespace App\Http\Controllers;

use App\Models\EventDocument;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function show(EventDocument $document)
    {
        $this->authorizeDocument($document);

        abort_unless(Storage::disk($document->disk)->exists($document->path), 404, 'File tidak ditemukan.');

        return response()->file(Storage::disk($document->disk)->path($document->path), [
            'Content-Type' => $document->mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function download(EventDocument $document)
    {
        $this->authorizeDocument($document);

        abort_unless(Storage::disk($document->disk)->exists($document->path), 404, 'File tidak ditemukan.');

        return Storage::disk($document->disk)->download($document->path, $document->original_name);
    }

    private function authorizeDocument(EventDocument $document): void
    {
        $document->loadMissing('event:id,applicant_id');
        $user = auth()->user();
        abort_unless($user && $user->status === 'active', 403, 'Akun Anda tidak aktif.');
        $allowed = $user->isRole('admin', 'kaprodi') || $document->event->applicant_id === $user->id;

        abort_unless($allowed, 403, 'Anda tidak memiliki akses ke dokumen ini.');
    }
}
