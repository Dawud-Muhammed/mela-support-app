<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCampusCaseRequest;
use App\Models\CampusCase;
use App\Models\CaseUpdate;
use App\Models\Category;
use App\Models\UrgentContact;
use App\Services\FileUploadService;
use App\Services\UnionAlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PublicPortalController extends Controller
{
    public function landing(): View
    {
        $categories = Category::active()->get();
        $urgentContacts = UrgentContact::active()
            ->where('pathway_type', UrgentContact::PATHWAY_URGENT)
            ->take(3)
            ->get();
        $independentContacts = UrgentContact::active()
            ->where('pathway_type', UrgentContact::PATHWAY_INDEPENDENT)
            ->get();

        return view('public.landing', compact('categories', 'urgentContacts', 'independentContacts'));
    }

    public function urgentHelp(): View
    {
        $urgentContacts = UrgentContact::active()
            ->where('pathway_type', UrgentContact::PATHWAY_URGENT)
            ->get();
        $independentContacts = UrgentContact::active()
            ->where('pathway_type', UrgentContact::PATHWAY_INDEPENDENT)
            ->get();

        return view('public.urgent-help', compact('urgentContacts', 'independentContacts'));
    }

    public function create(): View
    {
        $categories = Category::active()->get();
        $pathway = request()->query('pathway') === CampusCase::PATHWAY_INDEPENDENT
            ? CampusCase::PATHWAY_INDEPENDENT
            : CampusCase::PATHWAY_UNION;

        return view('public.report', compact('categories', 'pathway'));
    }

    public function createIndependent(): View
    {
        $categories = Category::active()->get();
        $pathway = CampusCase::PATHWAY_INDEPENDENT;
        $independentContacts = UrgentContact::active()
            ->where('pathway_type', UrgentContact::PATHWAY_INDEPENDENT)
            ->get();

        return view('public.report', compact('categories', 'pathway', 'independentContacts'));
    }

    public function store(
        StoreCampusCaseRequest $request,
        FileUploadService $files,
        UnionAlertService $alerts,
    ): RedirectResponse {
        $validated = $request->validated();
        $pathway = $validated['pathway'] ?? CampusCase::PATHWAY_UNION;
        $isAnonymous = $validated['identity_mode'] === 'anonymous';

        $reference = CampusCase::generateUniqueReference();
        $accessCode = CampusCase::generateAccessCode();

        try {
            $storedAttachments = $files->storeCaseAttachments($validated['attachments'] ?? []);
        } catch (Throwable $exception) {
            Log::warning('Case evidence storage failed.', ['exception_type' => $exception::class]);

            throw ValidationException::withMessages([
                'attachments' => 'We could not save your evidence. Reattach the files and try again, or submit the report without them.',
            ])->status(503);
        }

        try {
            $case = DB::transaction(function () use (
                $validated,
                $pathway,
                $isAnonymous,
                $reference,
                $accessCode,
                $storedAttachments,
            ) {
                $category = Category::query()->where('is_active', true)->lockForUpdate()->find($validated['category_id']);

                if (! $category) {
                    throw ValidationException::withMessages([
                        'category_id' => 'Choose an available report category.',
                    ]);
                }

                $case = CampusCase::create([
                    'reference' => $reference,
                    'access_code_hash' => $accessCode['hash'],
                    'pathway' => $pathway,
                    'category_id' => $category->id,
                    'subject' => $validated['subject'],
                    'description' => $validated['description'],
                    'incident_date' => $validated['incident_date'] ?? null,
                    'location' => $validated['location'] ?? null,
                    'is_anonymous' => $isAnonymous,
                    'is_sensitive' => $pathway === CampusCase::PATHWAY_INDEPENDENT
                        || $category->default_sensitive
                        || ($validated['is_sensitive'] ?? false),
                    'reporter_type' => $isAnonymous ? null : ($validated['reporter_type'] ?? 'student'),
                    'reporter_name' => $isAnonymous ? null : ($validated['reporter_name'] ?? null),
                    'reporter_id_number' => $isAnonymous ? null : ($validated['reporter_id_number'] ?? null),
                    'reporter_department' => $isAnonymous ? null : ($validated['reporter_department'] ?? null),
                    'reporter_contact' => $isAnonymous ? null : ($validated['reporter_contact'] ?? null),
                    'status' => CampusCase::STATUS_NEW,
                    'telegram_status' => CampusCase::TELEGRAM_PENDING,
                ]);

                foreach ($storedAttachments as $attachment) {
                    $case->attachments()->create(array_merge($attachment, [
                        'uploaded_by_type' => 'reporter',
                    ]));
                }

                CaseUpdate::create([
                    'campus_case_id' => $case->id,
                    'author_role' => 'system',
                    'is_internal' => false,
                    'status_to' => CampusCase::STATUS_NEW,
                    'body' => $pathway === CampusCase::PATHWAY_INDEPENDENT
                        ? 'Report received via the Independent BiT Oversight pathway.'
                        : 'Report received by the BiT Students’ Union inbox.',
                ]);

                return $case->setRelation('category', $category);
            });
        } catch (Throwable $exception) {
            $files->discardCaseAttachments($storedAttachments);

            throw $exception;
        }

        try {
            $alerts->sendNewCaseAlert($case);
        } catch (Throwable $e) {
            Log::warning('Telegram alert dispatch failed after case save: '.$e->getMessage(), [
                'case_reference' => $case->reference,
            ]);
        }

        session()->put('case_receipt', [
            'reference' => $case->reference,
            'access_code' => $accessCode['formatted'],
            'pathway' => $case->pathway,
            'is_sensitive' => $case->is_sensitive,
            'is_anonymous' => $case->is_anonymous,
            'category_name' => $case->category->name,
            'submitted_at' => $case->created_at->format('M j, Y · g:i A'),
        ]);

        return redirect()->route('report.receipt');
    }

    public function receipt(): View|RedirectResponse
    {
        $receipt = session('case_receipt');

        if (! is_array($receipt) || empty($receipt['reference']) || empty($receipt['access_code'])) {
            return redirect()->route('track.form')
                ->with('status', 'Enter your case reference and private access code to view your case.');
        }

        return view('public.receipt', compact('receipt'));
    }
}
