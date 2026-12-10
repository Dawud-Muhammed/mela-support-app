<?php

namespace App\Http\Controllers;

use App\Models\CampusCase;
use App\Services\FileUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CaseTrackingController extends Controller
{
    public function form(Request $request): View
    {
        $prefillReference = strtoupper(trim((string) $request->query('reference', '')));

        return view('public.track', compact('prefillReference'));
    }

    public function lookup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reference' => ['required', 'string', 'max:32'],
            'access_code' => ['required', 'string', 'max:32'],
        ]);

        $reference = strtoupper(trim($validated['reference']));
        $case = CampusCase::where('reference', $reference)->first();

        if (! $case || ! $case->verifyAccessCode($validated['access_code'])) {
            return back()
                ->withInput(['reference' => $reference])
                ->withErrors([
                    'access_code' => 'We could not verify that Case Reference and Private Access Code combination.',
                ]);
        }

        session()->put("tracked_case_ids.{$case->id}", true);

        return redirect()->route('track.show', ['case' => $case->reference]);
    }

    public function show(CampusCase $case): View|RedirectResponse
    {
        if (! $this->isAuthorizedInSession($case)) {
            return redirect()
                ->route('track.form', ['reference' => $case->reference])
                ->withErrors(['access_code' => 'Please enter your Private Access Code to view this case.']);
        }

        $case->load([
            'category',
            'assignedUser:id,name,title',
            'attachments',
            'publicUpdates.user:id,name,title',
        ]);

        return view('public.track-show', compact('case'));
    }

    public function storeUpdate(Request $request, CampusCase $case, FileUploadService $files): RedirectResponse
    {
        if (! $this->isAuthorizedInSession($case)) {
            abort(403, 'Tracking session expired or unauthorized.');
        }

        $maxUpload = (int) (config('case-evidence.max_upload_kib') ?? 20480);

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:3000'],
            'attachments' => ['nullable', 'array', 'max:3'],
            'attachments.*' => [
                'file',
                'mimetypes:image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime',
                "max:{$maxUpload}",
            ],
        ]);

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $uploadedFile) {
                $stored = $files->storeCaseAttachment($uploadedFile);
                $case->attachments()->create(array_merge($stored, [
                    'uploaded_by_type' => 'reporter',
                ]));
            }
        }

        $previousStatus = $case->status;
        $nextStatus = $previousStatus === CampusCase::STATUS_WAITING_FOR_INFO
            ? CampusCase::STATUS_UNDER_REVIEW
            : null;

        $case->updates()->create([
            'author_role' => 'reporter',
            'is_internal' => false,
            'status_from' => $nextStatus ? $previousStatus : null,
            'status_to' => $nextStatus,
            'body' => $validated['body'],
        ]);

        if ($nextStatus) {
            $case->update(['status' => $nextStatus]);
        }

        return redirect()
            ->route('track.show', ['case' => $case->reference])
            ->with('success', 'Your update has been added to the case.');
    }

    public function forget(CampusCase $case): RedirectResponse
    {
        session()->forget("tracked_case_ids.{$case->id}");

        return redirect()->route('track.form')
            ->with('status', 'Your private tracking session has been locked.');
    }

    private function isAuthorizedInSession(CampusCase $case): bool
    {
        return session()->get("tracked_case_ids.{$case->id}") === true;
    }
}
