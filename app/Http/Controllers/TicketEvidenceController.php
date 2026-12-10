<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\FileUploadService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class TicketEvidenceController extends Controller
{
    public function __invoke(Ticket $ticket, string $kind, FileUploadService $files): Response
    {
        Gate::authorize('view', $ticket);

        $path = match ($kind) {
            'problem' => $ticket->evidence_path,
            'resolution' => $ticket->resolution_evidence_path,
            default => null,
        };
        abort_unless($path, 404);

        $blob = $files->readBlob($path);
        abort_if($blob->notFound(), 404);
        abort_unless($blob->successful(), 502);

        $contentType = $blob->header('Content-Type');
        if (! in_array($contentType, ['image/jpeg', 'image/png', 'image/gif', 'image/bmp', 'image/webp'], true)) {
            $contentType = 'application/octet-stream';
        }

        return response($blob->body(), 200, [
            'Content-Type' => $contentType,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
