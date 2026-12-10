<?php

namespace App\Http\Controllers;

use App\Models\CaseAttachment;
use App\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class CaseAttachmentController extends Controller
{
    public function __invoke(Request $request, CaseAttachment $attachment, FileUploadService $files): Response
    {
        $case = $attachment->campusCase;
        $user = $request->user();

        $authorizedAsStaff = $user !== null && Gate::forUser($user)->allows('view', $case);
        $authorizedAsReporter = $request->session()->get("tracked_case_ids.{$case->id}") === true;

        abort_unless($authorizedAsStaff || $authorizedAsReporter, 403, 'Unauthorized to access this attachment.');

        return $files->serveAttachment($attachment);
    }
}
