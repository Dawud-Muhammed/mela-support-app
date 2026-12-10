<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateCampusCaseRequest;
use App\Models\CampusCase;
use App\Models\Category;
use App\Models\User;
use App\Services\FileUploadService;
use App\Services\UnionAlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class UnionInboxController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', CampusCase::class);

        $user = $request->user();
        $baseQuery = $this->scopedBaseQuery($user);
        $followUpDeadline = now()->addHours(24);

        $counts = [
            'all' => (clone $baseQuery)->count(),
            CampusCase::STATUS_NEW => (clone $baseQuery)->where('status', CampusCase::STATUS_NEW)->count(),
            CampusCase::STATUS_UNDER_REVIEW => (clone $baseQuery)->where('status', CampusCase::STATUS_UNDER_REVIEW)->count(),
            CampusCase::STATUS_SENT_TO_OFFICE => (clone $baseQuery)->where('status', CampusCase::STATUS_SENT_TO_OFFICE)->count(),
            CampusCase::STATUS_WAITING_FOR_INFO => (clone $baseQuery)->where('status', CampusCase::STATUS_WAITING_FOR_INFO)->count(),
            CampusCase::STATUS_RESOLVED => (clone $baseQuery)->where('status', CampusCase::STATUS_RESOLVED)->count(),
            'follow_up_due' => (clone $baseQuery)
                ->where('status', '!=', CampusCase::STATUS_RESOLVED)
                ->whereNotNull('next_follow_up_at')
                ->where('next_follow_up_at', '<=', $followUpDeadline)
                ->count(),
            'telegram_failed' => (clone $baseQuery)
                ->where('telegram_status', CampusCase::TELEGRAM_FAILED)
                ->count(),
        ];

        $query = (clone $baseQuery)->with(['category', 'assignedUser:id,name,title']);

        $searchInput = $request->query('q');
        $search = is_string($searchInput) ? trim($searchInput) : '';
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where('reference', 'like', $like)
                    ->orWhere('subject', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('referred_office', 'like', $like)
                    ->orWhere('reporter_name', 'like', $like)
                    ->orWhere('reporter_id_number', 'like', $like);
            });
        }

        $statusInput = $request->query('status');
        $statusFilter = is_string($statusInput) && isset(CampusCase::STATUSES[$statusInput]) ? $statusInput : 'all';
        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        $categoryInput = filter_var($request->query('category'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $categories = Category::active()
            ->when($categoryInput !== false, fn ($query) => $query->orWhere('id', $categoryInput))
            ->get();
        $categoryFilter = $categoryInput !== false && $categories->contains('id', $categoryInput) ? $categoryInput : null;
        if ($categoryFilter !== null) {
            $query->where('category_id', $categoryFilter);
        }

        $scopeOptions = [
            'all' => 'All assignees',
            'mine' => 'Assigned to me',
            'unassigned' => 'Unassigned',
            'follow_up_due' => 'Follow-up due (24h / overdue)',
            'sensitive' => 'Sensitive only',
            'telegram_failed' => 'Telegram failed',
        ];
        if (! $user->canViewSensitiveCases()) {
            unset($scopeOptions['sensitive']);
        }
        $scopeInput = $request->query('scope');
        $scopeFilter = is_string($scopeInput) && isset($scopeOptions[$scopeInput]) ? $scopeInput : 'all';
        match ($scopeFilter) {
            'mine' => $query->where('assigned_to', $user->id),
            'unassigned' => $query->whereNull('assigned_to'),
            'follow_up_due' => $query->where('status', '!=', CampusCase::STATUS_RESOLVED)
                ->whereNotNull('next_follow_up_at')
                ->where('next_follow_up_at', '<=', $followUpDeadline),
            'sensitive' => $query->where('is_sensitive', true),
            'telegram_failed' => $query->where('telegram_status', CampusCase::TELEGRAM_FAILED),
            default => null,
        };

        $filters = array_filter([
            'q' => $search,
            'category' => $categoryFilter,
            'status' => $statusFilter !== 'all' ? $statusFilter : null,
            'scope' => $scopeFilter !== 'all' ? $scopeFilter : null,
        ], fn ($value) => $value !== null && $value !== '');

        $cases = $query
            ->orderByRaw("CASE WHEN status = 'resolved' THEN 1 ELSE 0 END ASC")
            ->orderByRaw('CASE WHEN next_follow_up_at IS NOT NULL THEN 0 ELSE 1 END ASC')
            ->orderBy('next_follow_up_at')
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->appends($filters);

        return view('union.inbox', compact(
            'cases',
            'counts',
            'categories',
            'search',
            'statusFilter',
            'categoryFilter',
            'scopeFilter',
            'scopeOptions',
            'filters',
        ));
    }

    public function show(CampusCase $case): View
    {
        Gate::authorize('view', $case);

        $case->load([
            'category',
            'assignedUser:id,name,title',
            'resolvedByUser:id,name,title',
            'attachments',
            'updates.user:id,name,title,role',
        ]);

        $assignableUsers = $this->assignableUsersFor($case);

        return view('union.case-show', compact('case', 'assignableUsers'));
    }

    public function update(UpdateCampusCaseRequest $request, CampusCase $case): RedirectResponse
    {
        $caseUrl = route('union.cases.show', ['case' => $case->reference]);
        $validated = $request->validated();
        $user = $request->user();
        $assignedTo = isset($validated['assigned_to']) ? (int) $validated['assigned_to'] : null;
        if ($assignedTo !== null) {
            $assignee = User::find($assignedTo);
            $validAssignee = $assignee
                && $assignee->is_active
                && ($case->pathway === CampusCase::PATHWAY_INDEPENDENT
                    ? $assignee->isIndependentOversight()
                    : ($assignee->isUnionStaff() && (! $case->is_sensitive || $assignee->canViewSensitiveCases())));
            if (! $validAssignee) {
                throw ValidationException::withMessages(['assigned_to' => 'The selected reviewer cannot handle this case.'])->redirectTo($caseUrl);
            }
        }

        DB::transaction(function () use ($case, $validated, $user, $assignedTo): void {
            $case = $case->newQuery()->lockForUpdate()->findOrFail($case->getKey());
            $this->saveCasework($case, $validated, $user, $assignedTo);
        }, 3);

        return redirect($caseUrl)->with('success', 'Case record updated.');
    }

    private function saveCasework(CampusCase $case, array $validated, User $user, ?int $assignedTo): void
    {
        $previousStatus = $case->status;
        $newStatus = $validated['status'];
        $previousAssigneeId = $case->assigned_to === null ? null : (int) $case->assigned_to;
        $previousReferredOffice = $case->referred_office;
        $referredOffice = trim((string) ($validated['referred_office'] ?? '')) ?: null;
        $referredContact = trim((string) ($validated['referred_contact'] ?? '')) ?: null;
        $publicNote = trim((string) ($validated['public_note'] ?? ''));

        $updateData = [
            'status' => $newStatus,
            'assigned_to' => $assignedTo,
            'referred_office' => $referredOffice,
            'referred_contact' => $referredContact,
            'next_follow_up_at' => $validated['next_follow_up_at'] ?? null,
        ];

        if ($referredOffice !== null && $case->referred_at === null) {
            $updateData['referred_at'] = now();
        }

        if ($newStatus === CampusCase::STATUS_RESOLVED) {
            $updateData['resolution_summary'] = $validated['resolution_summary'];
            if ($previousStatus !== CampusCase::STATUS_RESOLVED || $case->resolved_at === null) {
                $updateData['resolved_at'] = now();
                $updateData['resolved_by'] = $user->id;
            }
        } elseif ($previousStatus === CampusCase::STATUS_RESOLVED) {
            $updateData['resolved_at'] = null;
            $updateData['resolved_by'] = null;
        }

        $case->update($updateData);

        if ($previousStatus !== $newStatus) {
            if ($publicNote === '') {
                $publicNote = 'Status updated to '.CampusCase::STATUSES[$newStatus]
                    .($referredOffice && $newStatus === CampusCase::STATUS_SENT_TO_OFFICE
                        ? " (Referred to {$referredOffice})."
                        : '.');
            }

            $case->updates()->create([
                'user_id' => $user->id,
                'author_role' => 'union',
                'is_internal' => false,
                'status_from' => $previousStatus,
                'status_to' => $newStatus,
                'body' => $publicNote,
            ]);
        } elseif ($publicNote !== '') {
            $case->updates()->create([
                'user_id' => $user->id,
                'author_role' => 'union',
                'is_internal' => false,
                'body' => $publicNote,
            ]);
        }

        if ($previousAssigneeId !== $assignedTo || $previousReferredOffice !== $case->referred_office) {
            $changes = [];
            if ($previousAssigneeId !== $assignedTo) {
                $assigneeName = $case->assignedUser?->name ?? 'Unassigned';
                $changes[] = "Handler set to {$assigneeName}";
            }
            if ($previousReferredOffice !== $case->referred_office && $case->referred_office) {
                $changes[] = "Referral recorded: {$case->referred_office}"
                    .($case->referred_contact ? " ({$case->referred_contact})" : '');
            }
            if ($changes !== []) {
                $case->updates()->create([
                    'user_id' => $user->id,
                    'author_role' => 'union',
                    'is_internal' => true,
                    'body' => implode(' · ', $changes),
                ]);
            }
        }
    }

    public function storeNote(Request $request, CampusCase $case, FileUploadService $files): RedirectResponse
    {
        Gate::authorize('update', $case);

        $maxUpload = (int) (config('case-evidence.max_upload_kib') ?? 20480);
        $caseUrl = route('union.cases.show', ['case' => $case->reference]);

        try {
            $validated = $request->validate([
                'visibility' => ['required', 'in:public,internal'],
                'body' => ['required', 'string', 'min:2', 'max:3000'],
                'attachments' => ['exclude_if:visibility,internal', 'nullable', 'array', 'list', 'max:2'],
                'attachments.*' => [
                    'exclude_if:visibility,internal',
                    'required',
                    'file',
                    'mimetypes:image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime',
                    "max:{$maxUpload}",
                ],
            ]);
        } catch (ValidationException $exception) {
            throw $exception->redirectTo($caseUrl);
        }

        $isInternal = $validated['visibility'] === 'internal';
        $userId = $request->user()->id;

        try {
            $attachments = $files->storeCaseAttachments($validated['attachments'] ?? []);
        } catch (Throwable $exception) {
            Log::warning('Union response attachments could not be saved.', ['exception_type' => $exception::class]);

            throw ValidationException::withMessages([
                'attachments' => 'The response files could not be saved. Select them again, or post the update without files.',
            ])->redirectTo($caseUrl)->status(503);
        }

        try {
            DB::transaction(function () use ($case, $attachments, $validated, $isInternal, $userId): void {
                foreach ($attachments as $attachment) {
                    $case->attachments()->create(array_merge($attachment, [
                        'uploaded_by_type' => 'union',
                        'uploaded_by_user_id' => $userId,
                    ]));
                }

                $case->updates()->create([
                    'user_id' => $userId,
                    'author_role' => 'union',
                    'is_internal' => $isInternal,
                    'body' => $validated['body'],
                ]);
            }, 3);
        } catch (Throwable $exception) {
            $files->discardCaseAttachments($attachments);

            throw $exception;
        }

        return redirect($caseUrl)
            ->with('success', $isInternal ? 'Internal note saved (hidden from reporter).' : 'Update posted to reporter tracker.');
    }

    public function retryTelegram(CampusCase $case, UnionAlertService $alerts): RedirectResponse
    {
        Gate::authorize('update', $case);

        $ok = $alerts->sendNewCaseAlert($case->load('category'));

        return redirect()
            ->route('union.cases.show', ['case' => $case->reference])
            ->with(
                $ok ? 'success' : 'error',
                $ok
                    ? 'Generic Telegram alert delivered to the approved group.'
                    : 'Telegram delivery failed: '.($case->fresh()->telegram_last_error ?? 'Check bot token and chat ID.'),
            );
    }

    private function scopedBaseQuery(User $user)
    {
        $query = CampusCase::query();

        if ($user->isIndependentOversight()) {
            return $query->where('pathway', CampusCase::PATHWAY_INDEPENDENT);
        }

        $query->where('pathway', CampusCase::PATHWAY_UNION);

        if (! $user->canViewSensitiveCases()) {
            $query->where('is_sensitive', false);
        }

        return $query;
    }

    private function assignableUsersFor(CampusCase $case)
    {
        if ($case->pathway === CampusCase::PATHWAY_INDEPENDENT) {
            return User::where('is_active', true)
                ->where('role', User::ROLE_INDEPENDENT_OVERSIGHT)
                ->orderBy('name')
                ->get(['id', 'name', 'title', 'role']);
        }

        $query = User::where('is_active', true)
            ->whereIn('role', [User::ROLE_UNION_LEAD, User::ROLE_UNION_REVIEWER]);

        if ($case->is_sensitive) {
            $query->where(function ($q) {
                $q->where('role', User::ROLE_UNION_LEAD)
                    ->orWhere('can_view_sensitive', true);
            });
        }

        return $query->orderBy('name')->get(['id', 'name', 'title', 'role']);
    }
}
