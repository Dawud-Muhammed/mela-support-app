<?php

namespace App\Http\Controllers;

use App\Models\CampusCase;
use App\Services\FileUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class CaseTrackingController extends Controller
{
    public function form(Request $request): View
    {
        $prefillReference = $this->normalizeReference($request->query('reference'));

        return view('public.track', compact('prefillReference'));
    }

    public function lookup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reference' => ['required', 'string', 'max:32'],
            'access_code' => ['required', 'string', 'max:32'],
        ]);

        $reference = $this->normalizeReference($validated['reference']);
        $case = CampusCase::where('reference', $reference)->first();

        if (! $case || ! $case->verifyAccessCode($validated['access_code'])) {
            return redirect()->route('track.form')
                ->withInput(['reference' => $reference])
                ->withErrors([
                    'access_code' => 'We could not verify that Case Reference and Private Access Code combination.',
                ]);
        }

        $request->session()->put("tracked_case_ids.{$case->id}", true);

        return redirect()->route('track.show', ['case' => $case->reference]);
    }

    public function show(Request $request, string $case): View|RedirectResponse
    {
        $reference = $this->normalizeReference($case);
        $case = $reference === '' ? null : CampusCase::where('reference', $reference)->first();

        if (! $case || ! $this->isAuthorizedInSession($request, $case)) {
            return $this->requestAccessCode($reference, 'Please enter your Private Access Code to view this case.');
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
        if (! $this->isAuthorizedInSession($request, $case)) {
            abort_if($request->expectsJson(), 403, 'Tracking session expired or unauthorized.');

            return $this->requestAccessCode($case->reference, 'Unlock the tracker again before sending your follow-up.');
        }

        $maxUpload = (int) (config('case-evidence.max_upload_kib') ?? 20480);

        $trackerUrl = route('track.show', ['case' => $case->reference]);

        try {
            $validated = $request->validate([
                'body' => ['required', 'string', 'min:2', 'max:3000'],
                'attachments' => ['nullable', 'array', 'list', 'max:3'],
                'attachments.*' => [
                    'required',
                    'file',
                    'mimetypes:image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime',
                    "max:{$maxUpload}",
                ],
            ]);
        } catch (ValidationException $exception) {
            throw $exception->redirectTo($trackerUrl);
        }

        try {
            $attachments = $files->storeCaseAttachments($validated['attachments'] ?? []);
        } catch (Throwable $exception) {
            Log::warning('Follow-up evidence storage failed.', ['exception_type' => $exception::class]);

            throw ValidationException::withMessages([
                'attachments' => 'We could not save the evidence files. Select them again, or send your follow-up without files.',
            ])->status(503)->redirectTo($trackerUrl);
        }

        try {
            DB::transaction(function () use ($case, $attachments, $validated): void {
                $current = CampusCase::query()->lockForUpdate()->findOrFail($case->id);
                $waitingForInfo = $current->status === CampusCase::STATUS_WAITING_FOR_INFO;

                foreach ($attachments as $attachment) {
                    $current->attachments()->create(array_merge($attachment, [
                        'uploaded_by_type' => 'reporter',
                    ]));
                }

                $current->updates()->create([
                    'author_role' => 'reporter',
                    'is_internal' => false,
                    'status_from' => $waitingForInfo ? CampusCase::STATUS_WAITING_FOR_INFO : null,
                    'status_to' => $waitingForInfo ? CampusCase::STATUS_UNDER_REVIEW : null,
                    'body' => $validated['body'],
                ]);

                if ($waitingForInfo) {
                    $current->update(['status' => CampusCase::STATUS_UNDER_REVIEW]);
                }
            }, 3);
        } catch (Throwable $exception) {
            $files->discardCaseAttachments($attachments);

            throw $exception;
        }

        return redirect($trackerUrl)
            ->with('success', 'Your update has been added to the case.');
    }

    public function forget(Request $request, CampusCase $case): RedirectResponse
    {
        $session = $request->session();
        $session->forget("tracked_case_ids.{$case->id}");
        if ($session->get('case_receipt.reference') === $case->reference) {
            $session->forget('case_receipt');
        }

        return redirect()->route('track.form')
            ->with('status', 'Your private tracking session has been locked.');
    }

    private function requestAccessCode(string $reference, string $message): RedirectResponse
    {
        return redirect()
            ->route('track.form', $reference === '' ? [] : ['reference' => $reference])
            ->withErrors(['access_code' => $message]);
    }

    private function normalizeReference(mixed $value): string
    {
        $reference = is_string($value) ? trim($value) : '';

        return mb_strlen($reference) <= 32 ? strtoupper($reference) : '';
    }

    private function isAuthorizedInSession(Request $request, CampusCase $case): bool
    {
        return $request->session()->get("tracked_case_ids.{$case->id}") === true;
    }
}
