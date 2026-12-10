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
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UnionInboxController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', CampusCase::class);

        $user = $request->user();
        $baseQuery = $this->scopedBaseQuery($user);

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
                ->where('next_follow_up_at', '<=', now()->addHours(24))
                ->count(),
            'telegram_failed' => (clone $baseQuery)
                ->where('telegram_status', CampusCase::TELEGRAM_FAILED)
                ->count(),
        ];

        $query = (clone $baseQuery)->with(['category', 'assignedUser:id,name,title']);

        $search = trim((string) $request->query('q', ''));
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

        $statusFilter = (string) $request->query('status', 'all');
        if ($statusFilter !== 'all' && array_key_exists($statusFilter, CampusCase::STATUSES)) {
            $query->where('status', $statusFilter);
        }

        $categoryFilter = $request->query('category');
        if (! empty($categoryFilter) && $categoryFilter !== 'all') {
            $query->where('category_id', $categoryFilter);
        }

        $scopeFilter = (string) $request->query('scope', 'all');
        match ($scopeFilter) {
            'mine' => $query->where('assigned_to', $user->id),
            'unassigned' => $query->whereNull('assigned_to'),
            'follow_up_due' => $query->where('status', '!=', CampusCase::STATUS_RESOLVED)
                ->whereNotNull('next_follow_up_at')
                ->where('next_follow_up_at', '<=', now()->addHours(24)),
            'sensitive' => $query->where('is_sensitive', true),
            'telegram_failed' => $query->where('telegram_status', CampusCase::TELEGRAM_FAILED),
            default => null,
        };

        $cases = $query
            ->orderByRaw("CASE WHEN status = 'resolved' THEN 1 ELSE 0 END ASC")
            ->orderByRaw('CASE WHEN next_follow_up_at IS NOT NULL THEN 0 ELSE 1 END ASC')
            ->orderBy('next_follow_up_at')
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        $categories = Category::active()->get();

        return view('union.inbox', compact(
            'cases',
            'counts',
            'categories',
            'search',
            'statusFilter',
            'categoryFilter',
            'scopeFilter',
        ));
    }

    public function show(CampusCase $case, Request $request): View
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
        $validated = $request->validated();
        $user = $request->user();

        $previousStatus = $case->status;
        $newStatus = $validated['status'];

        $assignedTo = $validated['assigned_to'] ?? null;
        if ($assignedTo !== null) {
            $assignee = User::find($assignedTo);
            $validAssignee = $assignee
                && $assignee->is_active
                && ($case->pathway === CampusCase::PATHWAY_INDEPENDENT
                    ? $assignee->isIndependentOversight()
                    : ($assignee->isUnionStaff() && (! $case->is_sensitive || $assignee->canViewSensitiveCases())));
            abort_unless($validAssignee, 422, 'Selected handler is not authorized for this case.');
        }

        $referredOffice = trim((string) ($validated['referred_office'] ?? '')) ?: null;
        $referredContact = trim((string) ($validated['referred_contact'] ?? '')) ?: null;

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
            $updateData['resolved_at'] = $case->resolved_at ?? now();
            $updateData['resolved_by'] = $user->id;
        } elseif ($previousStatus === CampusCase::STATUS_RESOLVED) {
            $updateData['resolved_at'] = null;
            $updateData['resolved_by'] = null;
        }

        $previousAssigneeId = $case->assigned_to;
        $previousReferredOffice = $case->referred_office;

        $case->update($updateData);

        if ($previousStatus !== $newStatus) {
            $publicBody = trim((string) ($validated['public_note'] ?? ''));
            if ($publicBody === '') {
                $publicBody = 'Status updated to '.CampusCase::STATUSES[$newStatus]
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
                'body' => $publicBody,
            ]);
        } elseif (! empty(trim((string) ($validated['public_note'] ?? '')))) {
            $case->updates()->create([
                'user_id' => $user->id,
                'author_role' => 'union',
                'is_internal' => false,
                'body' => trim((string) $validated['public_note']),
            ]);
        }

        if ($previousAssigneeId !== $case->assigned_to || $previousReferredOffice !== $case->referred_office) {
            $changes = [];
            if ($previousAssigneeId !== $case->assigned_to) {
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

        return redirect()
            ->route('union.cases.show', ['case' => $case->reference])
            ->with('success', 'Case record updated.');
    }

    public function storeNote(Request $request, CampusCase $case, FileUploadService $files): RedirectResponse
    {
        Gate::authorize('update', $case);

        $maxUpload = (int) (config('case-evidence.max_upload_kib') ?? 20480);

        $validated = $request->validate([
            'visibility' => ['required', 'in:public,internal'],
            'body' => ['required', 'string', 'min:2', 'max:3000'],
            'attachments' => ['nullable', 'array', 'max:2'],
            'attachments.*' => [
                'file',
                'mimetypes:image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime',
                "max:{$maxUpload}",
            ],
        ]);

        $isInternal = $validated['visibility'] === 'internal';

        if (! $isInternal && $request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $uploadedFile) {
                $stored = $files->storeCaseAttachment($uploadedFile);
                $case->attachments()->create(array_merge($stored, [
                    'uploaded_by_type' => 'union',
                    'uploaded_by_user_id' => $request->user()->id,
                ]));
            }
        }

        $case->updates()->create([
            'user_id' => $request->user()->id,
            'author_role' => 'union',
            'is_internal' => $isInternal,
            'body' => $validated['body'],
        ]);

        return redirect()
            ->route('union.cases.show', ['case' => $case->reference])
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
