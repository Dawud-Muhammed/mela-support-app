@php
    $steps = \App\Models\CampusCase::STATUSES;
    $isIndependent = $case->pathway === \App\Models\CampusCase::PATHWAY_INDEPENDENT;
    $maxUploadKib = (int) (config('case-evidence.max_upload_kib') ?? 20480);
    $description = str_replace(["\r\n", "\r"], "\n", $case->description);
    $longDescription = mb_strlen($description) > 480 || substr_count($description, "\n") >= 5;
    $followUp = old('body');
@endphp
<x-portal-layout :title="'Track '.$case->reference">
    <div class="mx-auto max-w-6xl space-y-5 sm:space-y-6">
        <header class="panel p-4 sm:p-7">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="break-all rounded-lg bg-[var(--surface-subtle)] px-2.5 py-1 font-mono text-xs font-bold">{{ $case->reference }}</span>
                        <x-status-badge :status="$case->status" />
                        @if ($isIndependent)
                            <span class="rounded-full bg-[var(--accent-soft)] px-2.5 py-1 text-xs font-semibold text-[var(--accent-ink)]">Independent Oversight</span>
                        @endif
                    </div>
                    <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">{{ $case->subject }}</h1>
                    <p class="text-muted mt-2 break-words text-sm">
                        {{ $case->category?->name ?? 'General' }} · Submitted {{ $case->created_at->format('M j, Y · g:i A') }}
                    </p>
                </div>

                <form action="{{ route('track.forget', ['case' => $case->reference]) }}" method="POST" class="shrink-0">
                    @csrf
                    <button type="submit" class="button-secondary w-full sm:w-auto">
                        <x-icon name="lock" class="h-4 w-4" />
                        <span>Lock tracker</span>
                    </button>
                </form>
            </div>

            <ul class="mt-5 grid gap-1.5 border-t border-[var(--line)] pt-4 sm:grid-cols-5 sm:gap-2" aria-label="Case status">
                @foreach ($steps as $key => $label)
                    <li
                        class="flex min-w-0 items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-semibold sm:flex-col sm:text-center lg:flex-row lg:text-left {{ $case->status === $key ? 'bg-[var(--accent-soft)] text-[var(--accent-ink)]' : 'text-muted bg-[var(--surface-subtle)]' }}"
                        @if ($case->status === $key) aria-current="step" @endif
                    >
                        <span aria-hidden="true" class="h-2 w-2 shrink-0 rounded-full {{ $case->status === $key ? 'bg-[var(--accent)]' : 'border border-current' }}"></span>
                        {{ $label }}
                    </li>
                @endforeach
            </ul>
        </header>

        <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_19rem] lg:gap-6">
            <div class="min-w-0 space-y-5 lg:space-y-6">
                <section class="panel p-4 sm:p-6" aria-labelledby="report-summary-heading">
                    <h2 id="report-summary-heading" class="text-lg font-bold">Submitted report</h2>
                    @if ($longDescription)
                        <details class="group mt-3 rounded-xl border border-[var(--line)] bg-[var(--surface-subtle)]">
                            <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 rounded-xl px-3 py-2 text-sm font-semibold text-[var(--accent-ink)] marker:hidden hover:bg-[var(--accent-soft)]">
                                <span>View full description</span>
                                <x-icon name="arrow-right" class="h-4 w-4 shrink-0 transition-transform group-open:rotate-90" />
                            </summary>
                            <p class="text-muted whitespace-pre-wrap [overflow-wrap:anywhere] border-t border-[var(--line)] px-3 py-3 text-sm leading-relaxed">{{ $description }}</p>
                        </details>
                    @else
                        <p class="text-muted mt-3 whitespace-pre-wrap [overflow-wrap:anywhere] text-sm leading-relaxed">{{ $description }}</p>
                    @endif

                    @if ($case->incident_date || $case->location)
                        <dl class="mt-4 flex flex-wrap gap-x-5 gap-y-2 border-t border-[var(--line)] pt-4 text-sm">
                            @if ($case->incident_date)
                                <div>
                                    <dt class="text-muted text-xs font-semibold">Incident date</dt>
                                    <dd class="mt-0.5">{{ $case->incident_date->format('M j, Y') }}</dd>
                                </div>
                            @endif
                            @if ($case->location)
                                <div class="min-w-0">
                                    <dt class="text-muted text-xs font-semibold">Location</dt>
                                    <dd class="mt-0.5 break-words">{{ $case->location }}</dd>
                                </div>
                            @endif
                        </dl>
                    @endif

                    @if ($case->attachments->isNotEmpty())
                        <div class="mt-5 border-t border-[var(--line)] pt-4">
                            <h3 class="text-sm font-semibold">Private evidence files</h3>
                            <div class="mt-2.5 grid gap-3 sm:grid-cols-2">
                                @foreach ($case->attachments as $attachment)
                                    @php($attachmentUrl = route('attachments.show', $attachment))
                                    <div class="min-w-0 rounded-xl border border-[var(--line)] bg-[var(--surface-subtle)] p-2">
                                        @if ($attachment->isImage())
                                            <a href="{{ $attachmentUrl }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-lg">
                                                <img src="{{ $attachmentUrl }}" alt="{{ $attachment->original_name }}" loading="lazy" decoding="async" class="aspect-video w-full object-cover transition-transform duration-200 hover:scale-105 motion-reduce:transform-none">
                                            </a>
                                        @elseif ($attachment->isVideo())
                                            <video controls preload="none" class="aspect-video w-full rounded-lg bg-black">
                                                <source src="{{ $attachmentUrl }}" type="{{ $attachment->mime_type }}">
                                            </video>
                                        @endif
                                        <div class="flex items-center justify-between gap-2 pl-2 text-xs">
                                            <span class="truncate font-semibold" title="{{ $attachment->original_name }}">{{ $attachment->original_name }}</span>
                                            <a href="{{ $attachmentUrl }}" target="_blank" rel="noopener" class="flex min-h-11 shrink-0 items-center px-2 font-semibold text-[var(--accent-ink)] hover:underline" aria-label="Open {{ $attachment->original_name }}">Open</a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </section>

                <section class="panel p-4 sm:p-6" aria-labelledby="updates-heading">
                    <h2 id="updates-heading" class="text-lg font-bold">Official updates and replies</h2>
                    <p class="text-muted mt-1 text-sm">Review updates and reply if you have more information to share.</p>

                    <ol class="mt-4 space-y-3">
                        @forelse ($case->publicUpdates as $update)
                            <li class="rounded-xl border border-[var(--line)] p-3.5 sm:p-4 {{ $update->author_role === 'reporter' ? 'bg-[var(--accent-soft)] sm:ml-5' : 'bg-[var(--surface-subtle)]' }}">
                                <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1.5 text-xs">
                                    <span class="min-w-0 break-words font-bold">
                                        @if ($update->author_role === 'reporter')
                                            You
                                        @elseif ($update->author_role === 'system')
                                            Mela Support
                                        @else
                                            {{ $update->user?->name ?? ($isIndependent ? 'BiT Oversight Reviewer' : 'Students’ Union Reviewer') }}
                                        @endif
                                    </span>
                                    <time datetime="{{ $update->created_at->toIso8601String() }}" class="text-muted">{{ $update->created_at->format('M j, Y · g:i A') }}</time>
                                </div>
                                @if ($update->status_to)
                                    <p class="mt-2 text-xs font-semibold text-[var(--accent-ink)]">
                                        Status changed to {{ $steps[$update->status_to] ?? $update->status_to }}
                                    </p>
                                @endif
                                <p class="mt-2 whitespace-pre-wrap break-words text-sm leading-relaxed">{{ $update->body }}</p>
                            </li>
                        @empty
                            <li class="text-muted text-sm">There are no updates yet.</li>
                        @endforelse
                    </ol>

                    <form action="{{ route('track.updates.store', ['case' => $case->reference]) }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-4 border-t border-[var(--line)] pt-5">
                        @csrf
                        <div>
                            <label for="body" class="field-label">Add a follow-up</label>
                            <textarea
                                id="body"
                                name="body"
                                rows="4"
                                required
                                minlength="2"
                                maxlength="3000"
                                placeholder="Share additional details or answer a question from the reviewer."
                                class="field-control mt-1.5"
                                @error('body') aria-invalid="true" aria-describedby="follow-up-error" @enderror
                            >{{ is_string($followUp) ? $followUp : '' }}</textarea>
                            @error('body') <p id="follow-up-error" class="mt-2 text-sm text-[var(--danger-ink)]">{{ $message }}</p> @enderror
                        </div>

                        <div data-upload-wrapper>
                            <label for="track_attachments" class="field-label">Photo or video evidence <span class="text-muted font-normal">(optional)</span></label>
                            <input
                                id="track_attachments"
                                name="attachments[]"
                                type="file"
                                multiple
                                accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime"
                                data-evidence-input
                                data-max-upload-kib="{{ $maxUploadKib }}"
                                class="field-control mt-1.5"
                                aria-describedby="follow-up-attachments-help @if ($errors->has('attachments') || $errors->has('attachments.*')) follow-up-attachments-errors @endif"
                                @if ($errors->has('attachments') || $errors->has('attachments.*')) aria-invalid="true" @endif
                            >
                            <p id="follow-up-attachments-help" class="text-muted mt-2 text-xs leading-relaxed">Up to 3 private files, {{ round($maxUploadKib / 1024) }} MB each.</p>
                            <div data-upload-preview class="flex min-w-0 flex-wrap gap-2 [&>*]:max-w-full [&>*]:break-all" aria-live="polite"></div>
                            @if ($errors->has('attachments') || $errors->has('attachments.*'))
                                <ul id="follow-up-attachments-errors" class="mt-2 text-sm text-[var(--danger-ink)]">
                                    @foreach ($errors->get('attachments') as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                    @foreach ($errors->get('attachments.*') as $fileErrors)
                                        @foreach ($fileErrors as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    @endforeach
                                </ul>
                            @endif
                        </div>

                        <button type="submit" class="button-primary w-full sm:w-auto">
                            <span>Send follow-up</span>
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </button>
                    </form>
                </section>
            </div>

            <aside class="panel min-w-0 p-4 sm:p-6" aria-labelledby="handling-heading">
                <div class="flex items-center gap-2.5">
                    <x-icon name="clock" class="h-5 w-5 shrink-0 text-[var(--accent-ink)]" />
                    <h2 id="handling-heading" class="text-base font-bold">Handling and referral</h2>
                </div>
                <dl class="mt-4 space-y-4">
                    <div>
                        <dt class="text-muted text-xs font-semibold">Assigned reviewer</dt>
                        <dd class="mt-1 break-words text-sm font-medium">
                            @if ($case->assignedUser)
                                {{ $case->assignedUser->name }}@if ($case->assignedUser->title) ({{ $case->assignedUser->title }})@endif
                            @else
                                Awaiting assignment
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted text-xs font-semibold">Office or person contacted</dt>
                        <dd class="mt-1 break-words text-sm font-medium">{{ $case->referred_office ?: 'Not yet referred externally' }}</dd>
                        @if ($case->referred_contact)
                            <dd class="text-muted mt-1 break-words text-xs">{{ $case->referred_contact }}</dd>
                        @endif
                    </div>
                    <div>
                        <dt class="text-muted text-xs font-semibold">Next follow-up</dt>
                        <dd class="mt-1 text-sm font-medium">{{ $case->next_follow_up_at?->format('M j, Y · g:i A') ?? 'Not scheduled yet' }}</dd>
                    </div>
                </dl>

                @if ($case->status === \App\Models\CampusCase::STATUS_RESOLVED && $case->resolution_summary)
                    <div class="mt-5 rounded-xl bg-[var(--accent-soft)] p-3.5">
                        <h3 class="text-sm font-bold text-[var(--accent-ink)]">Confirmed outcome</h3>
                        <p class="mt-1 break-words text-sm">{{ $case->resolution_summary }}</p>
                    </div>
                @endif
            </aside>
        </div>
    </div>
</x-portal-layout>
