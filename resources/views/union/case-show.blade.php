@php
    $oldText = function (string $field, string|int|null $default = null): string {
        $value = old($field, $default);

        return is_scalar($value) ? (string) $value : '';
    };
    $selectedStatus = $oldText('status', $case->status);
    if (!isset(\App\Models\CampusCase::STATUSES[$selectedStatus])) {
        $selectedStatus = $case->status;
    }
    $noteVisibility = old('visibility', 'public') === 'internal' ? 'internal' : 'public';
    $telegramFailed = $case->telegram_status === \App\Models\CampusCase::TELEGRAM_FAILED;
    $telegramPending = $case->telegram_status === \App\Models\CampusCase::TELEGRAM_PENDING;
@endphp
<x-union-layout :title="'Case '.$case->reference">
    <header class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_minmax(14rem,21rem)]">
        <div class="min-w-0">
            <a href="{{ route('union.cases.index') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg text-sm font-semibold text-[var(--accent-ink)] hover:underline">
                <x-icon name="arrow-right" class="h-4 w-4 rotate-180" />
                Back to inbox
            </a>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <span class="break-all rounded-md bg-[var(--accent-soft)] px-2 py-1 font-mono text-xs font-semibold text-[var(--accent-ink)]">{{ $case->reference }}</span>
                <x-status-badge :status="$case->status" />
                @if($case->is_sensitive)
                    <span class="rounded-full border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-800">Restricted / Sensitive</span>
                @endif
                @if($case->pathway === 'independent')
                    <span class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-900">Independent Oversight</span>
                @endif
            </div>
            <h1 class="mt-3 break-words text-3xl font-extrabold tracking-tight sm:text-4xl">{{ $case->subject }}</h1>
            <p class="mt-2 text-sm text-muted">
                {{ $case->category?->name ?? 'General' }} · Received <time datetime="{{ $case->created_at->toIso8601String() }}">{{ $case->created_at->format('M j, Y · g:i A') }}</time>
            </p>
        </div>

        <section class="panel min-w-0 px-4 py-3 xl:mt-2" aria-label="Telegram alert status">
            <div class="flex flex-wrap items-center gap-2.5 text-sm">
                <x-icon name="shield" class="h-4 w-4 shrink-0 text-muted" />
                <p class="font-semibold">Telegram alert</p>
                @if($case->telegram_status === \App\Models\CampusCase::TELEGRAM_SENT)
                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-800">Sent</span>
                @elseif($telegramFailed)
                    <span class="rounded-full bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-800">Failed ({{ $case->telegram_attempts }} tries)</span>
                @elseif($telegramPending)
                    <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-900">Pending</span>
                @else
                    <span class="rounded-full bg-[var(--surface-subtle)] px-2 py-0.5 text-xs font-semibold text-muted">N/A</span>
                @endif
            </div>
            @if($case->telegram_last_error)
                <p class="mt-2 break-words text-xs text-[var(--danger-ink)]">{{ $case->telegram_last_error }}</p>
            @endif
            @if($telegramFailed || $telegramPending)
                <form action="{{ route('union.cases.retry-telegram', ['case' => $case->reference]) }}" method="POST" class="mt-3">
                    @csrf
                    <button type="submit" class="button-secondary w-full sm:w-auto">Retry Telegram alert</button>
                </form>
            @endif
        </section>
    </header>

    <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)] xl:grid-rows-[auto_1fr]">
        <section class="panel min-w-0 divide-y divide-[var(--line)]" aria-labelledby="report-details-heading">
            <div class="p-4 sm:p-6">
                <h2 id="report-details-heading" class="text-lg font-bold tracking-tight">Report details</h2>
                <p class="mt-3 whitespace-pre-line break-words text-sm leading-relaxed">{{ $case->description }}</p>
                <dl class="mt-5 grid gap-4 rounded-xl bg-[var(--surface-subtle)] p-4 text-sm sm:grid-cols-2">
                    <div class="min-w-0">
                        <dt class="text-xs font-medium text-muted">Incident date</dt>
                        <dd class="mt-1 font-semibold">{{ $case->incident_date?->format('M j, Y') ?? 'Not provided' }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-xs font-medium text-muted">Campus location</dt>
                        <dd class="mt-1 break-words font-semibold">{{ $case->location ?: 'Not provided' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="p-4 sm:p-6">
                <h3 class="text-base font-bold tracking-tight">Reporter identity</h3>
                @if($case->is_anonymous)
                    <p class="mt-3 flex items-start gap-2.5 rounded-xl bg-[var(--surface-subtle)] p-3.5 text-sm text-muted">
                        <x-icon name="lock" class="mt-0.5 h-4 w-4 shrink-0" />
                        Use reporter-visible updates to reach this anonymous reporter.
                    </p>
                @else
                    <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                        @foreach (['Role' => $case->reporter_type ? ucfirst($case->reporter_type) : 'Student', 'Name' => $case->reporter_name, 'ID number' => $case->reporter_id_number, 'Department' => $case->reporter_department, 'Safe contact' => $case->reporter_contact] as $label => $value)
                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-muted">{{ $label }}</dt>
                                <dd class="mt-0.5 break-words font-semibold">{{ $value ?: 'Not shared' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </div>

            @if($case->attachments->isNotEmpty())
                <div class="p-4 sm:p-6">
                    <h3 class="text-base font-bold tracking-tight">Private evidence attachments</h3>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        @foreach ($case->attachments as $attachment)
                            @php($attachmentUrl = route('attachments.show', $attachment))
                            <div class="min-w-0 rounded-xl border border-[var(--line)] bg-[var(--surface-subtle)] p-3">
                                @if($attachment->isImage())
                                    <a href="{{ $attachmentUrl }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-lg">
                                        <img src="{{ $attachmentUrl }}" alt="{{ $attachment->original_name }}" loading="lazy" decoding="async" class="aspect-video w-full object-cover">
                                    </a>
                                @elseif($attachment->isVideo())
                                    <video controls preload="metadata" class="aspect-video w-full rounded-lg bg-black">
                                        <source src="{{ $attachmentUrl }}" type="{{ $attachment->mime_type }}">
                                    </video>
                                @endif
                                <p class="mt-2 truncate text-sm font-semibold" title="{{ $attachment->original_name }}">{{ $attachment->original_name }}</p>
                                <div class="mt-1 flex flex-wrap items-center justify-between gap-x-2 text-xs">
                                    <span class="text-muted">{{ $attachment->formattedSize() }}</span>
                                    <a href="{{ $attachmentUrl }}" target="_blank" rel="noopener" class="inline-flex min-h-9 items-center rounded-md font-semibold text-[var(--accent-ink)] hover:underline" aria-label="Download {{ $attachment->original_name }}">Download</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        <section class="panel min-w-0 p-4 sm:p-6 xl:col-start-2 xl:row-start-1 xl:row-span-2" aria-labelledby="casework-heading">
            <h2 id="casework-heading" class="text-lg font-bold tracking-tight">Casework &amp; referral</h2>
            <p class="mt-1 text-sm text-muted">Assign a reviewer, record an office referral, or schedule a follow-up.</p>
            <form action="{{ route('union.cases.update', ['case' => $case->reference]) }}" method="POST" class="mt-5 grid gap-x-4 gap-y-4 sm:grid-cols-2 xl:grid-cols-1" x-data="{ status: @js($selectedStatus) }">
                @csrf
                @method('PATCH')

                <div class="min-w-0">
                    <label for="status" class="field-label mb-1.5">Case status</label>
                    <select id="status" name="status" x-model="status" required class="field-control" @error('status') aria-invalid="true" aria-describedby="status-error" @enderror>
                        @foreach (\App\Models\CampusCase::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected($selectedStatus === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-input-error id="status-error" class="mt-1.5" :messages="$errors->get('status')" />
                </div>

                <div class="min-w-0">
                    <label for="assigned_to" class="field-label mb-1.5">Handling reviewer</label>
                    <select id="assigned_to" name="assigned_to" class="field-control" @error('assigned_to') aria-invalid="true" aria-describedby="assigned-to-error" @enderror>
                        <option value="">Unassigned</option>
                        @foreach ($assignableUsers as $member)
                            <option value="{{ $member->id }}" @selected($oldText('assigned_to', $case->assigned_to) === (string) $member->id)>
                                {{ $member->name }} ({{ $member->title ?: $member->roleLabel() }})
                            </option>
                        @endforeach
                    </select>
                    <x-input-error id="assigned-to-error" class="mt-1.5" :messages="$errors->get('assigned_to')" />
                </div>

                <div class="min-w-0">
                    <label for="referred_office" class="field-label mb-1.5">Office contacted</label>
                    <input id="referred_office" name="referred_office" type="text" maxlength="160" value="{{ $oldText('referred_office', $case->referred_office) }}" placeholder="e.g. Registrar’s office" class="field-control" @error('referred_office') aria-invalid="true" aria-describedby="referred-office-error" @enderror>
                    <x-input-error id="referred-office-error" class="mt-1.5" :messages="$errors->get('referred_office')" />
                </div>

                <div class="min-w-0">
                    <label for="referred_contact" class="field-label mb-1.5">Staff member contacted</label>
                    <input id="referred_contact" name="referred_contact" type="text" maxlength="160" value="{{ $oldText('referred_contact', $case->referred_contact) }}" class="field-control" @error('referred_contact') aria-invalid="true" aria-describedby="referred-contact-error" @enderror>
                    <x-input-error id="referred-contact-error" class="mt-1.5" :messages="$errors->get('referred_contact')" />
                </div>

                <div class="min-w-0">
                    <label for="next_follow_up_at" class="field-label mb-1.5">Next follow-up</label>
                    <input id="next_follow_up_at" name="next_follow_up_at" type="datetime-local" value="{{ $oldText('next_follow_up_at', $case->next_follow_up_at?->format('Y-m-d\TH:i')) }}" class="field-control" @error('next_follow_up_at') aria-invalid="true" aria-describedby="next-follow-up-at-error" @enderror>
                    <x-input-error id="next-follow-up-at-error" class="mt-1.5" :messages="$errors->get('next_follow_up_at')" />
                </div>

                <div class="min-w-0 sm:col-span-2 xl:col-span-1" x-show="status === 'resolved'" @if($selectedStatus !== 'resolved') x-cloak @endif>
                    <label for="resolution_summary" class="field-label mb-1.5">Confirmed outcome summary</label>
                    <textarea id="resolution_summary" name="resolution_summary" rows="3" maxlength="3000" :required="status === 'resolved'" placeholder="Summarize the confirmed resolution" class="field-control" @error('resolution_summary') aria-invalid="true" aria-describedby="resolution-summary-error" @enderror>{{ $oldText('resolution_summary', $case->resolution_summary) }}</textarea>
                    <x-input-error id="resolution-summary-error" class="mt-1.5" :messages="$errors->get('resolution_summary')" />
                </div>

                <div class="min-w-0 sm:col-span-2 xl:col-span-1">
                    <label for="public_note" class="field-label mb-1.5">Public status message <span class="font-normal text-muted">(optional)</span></label>
                    <textarea id="public_note" name="public_note" rows="3" maxlength="3000" placeholder="Add a message for the reporter’s tracker" class="field-control" @error('public_note') aria-invalid="true" aria-describedby="public-note-error" @enderror>{{ $oldText('public_note') }}</textarea>
                    <x-input-error id="public-note-error" class="mt-1.5" :messages="$errors->get('public_note')" />
                </div>

                <button type="submit" class="button-primary w-full sm:col-span-2 xl:col-span-1">Save casework update</button>
            </form>

            @if($case->resolved_at)
                <p class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-xs font-medium text-emerald-900">
                    Resolved {{ $case->resolved_at->format('M j, Y · g:i A') }}
                    @if($case->resolvedByUser) by <strong>{{ $case->resolvedByUser->name }}</strong> @endif
                </p>
            @endif
        </section>

        <section class="panel min-w-0 xl:col-start-1 xl:row-start-2" aria-labelledby="case-activity-heading">
            <div class="p-4 sm:p-6">
                <h2 id="case-activity-heading" class="text-lg font-bold tracking-tight">Case activity</h2>
                @if($case->updates->isEmpty())
                    <p class="mt-2 text-sm text-muted">No updates have been posted.</p>
                @else
                    <ol class="mt-4 space-y-3">
                        @foreach ($case->updates as $update)
                            <li class="rounded-xl border border-[var(--line)] bg-[var(--surface-subtle)] p-3.5 sm:p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="break-words font-bold">
                                            @switch($update->author_role)
                                                @case('reporter') Reporter @break
                                                @case('system') System @break
                                                @default {{ $update->user?->name ?? 'Union Reviewer' }}
                                            @endswitch
                                        </span>
                                        <span class="rounded-full px-2 py-0.5 font-semibold {{ $update->is_internal ? 'bg-amber-50 text-amber-900' : 'bg-[var(--accent-soft)] text-[var(--accent-ink)]' }}">
                                            {{ $update->is_internal ? 'Internal only' : 'Reporter visible' }}
                                        </span>
                                    </div>
                                    <time class="text-muted" datetime="{{ $update->created_at->toIso8601String() }}">{{ $update->created_at->format('M j, Y · g:i A') }}</time>
                                </div>
                                @if($update->status_to)
                                    <p class="mt-2 text-xs font-semibold text-[var(--accent-ink)]">
                                        Status changed {{ $update->status_from ? (\App\Models\CampusCase::STATUSES[$update->status_from] ?? $update->status_from).' → ' : 'to ' }}{{ \App\Models\CampusCase::STATUSES[$update->status_to] ?? $update->status_to }}
                                    </p>
                                @endif
                                <p class="mt-2 whitespace-pre-line break-words text-sm leading-relaxed">{{ $update->body }}</p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>

            <form action="{{ route('union.cases.notes.store', ['case' => $case->reference]) }}" method="POST" enctype="multipart/form-data" class="space-y-4 border-t border-[var(--line)] p-4 sm:p-6" x-data="{ visibility: @js($noteVisibility) }">
                @csrf
                <fieldset>
                    <legend class="text-base font-bold tracking-tight">Add an update</legend>
                    <div class="mt-3 grid gap-2 sm:grid-cols-2">
                        @foreach (['public' => 'Reporter-visible update', 'internal' => 'Internal note'] as $value => $label)
                            <label class="flex min-h-11 cursor-pointer items-center gap-2.5 rounded-lg border border-[var(--line)] px-3 py-2 text-sm font-semibold transition-colors hover:bg-[var(--surface-subtle)] has-[:checked]:border-[var(--accent)] has-[:checked]:bg-[var(--accent-soft)] has-[:checked]:text-[var(--accent-ink)]">
                                <input type="radio" name="visibility" value="{{ $value }}" x-model="visibility" @checked($noteVisibility === $value) />
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <x-input-error class="mt-1.5" :messages="$errors->get('visibility')" />
                </fieldset>

                <p x-show="visibility === 'internal'" @if($noteVisibility !== 'internal') x-cloak @endif class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">Only authorized reviewers can see internal notes.</p>

                <div>
                    <label for="update-body" class="field-label mb-1.5">Message</label>
                    <textarea id="update-body" name="body" rows="4" required minlength="2" maxlength="3000" class="field-control" @error('body') aria-invalid="true" aria-describedby="update-body-error" @enderror>{{ $oldText('body') }}</textarea>
                    <x-input-error id="update-body-error" class="mt-1.5" :messages="$errors->get('body')" />
                </div>

                <div x-show="visibility === 'public'" @if($noteVisibility !== 'public') x-cloak @endif>
                    <label for="update-attachments" class="field-label mb-1.5">Response files <span class="font-normal text-muted">(optional)</span></label>
                    <input id="update-attachments" type="file" name="attachments[]" multiple :disabled="visibility !== 'public'" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime" class="field-control" aria-describedby="update-attachments-hint">
                    <p id="update-attachments-hint" class="mt-1.5 text-xs text-muted">Up to two images or videos.</p>
                    <x-input-error class="mt-1.5" :messages="array_merge($errors->get('attachments'), ...array_values($errors->get('attachments.*')))" />
                </div>

                <button type="submit" class="button-primary w-full sm:w-auto">
                    <span x-text="visibility === 'internal' ? 'Save internal note' : 'Post reporter update'">{{ $noteVisibility === 'internal' ? 'Save internal note' : 'Post reporter update' }}</span>
                </button>
            </form>
        </section>
    </div>
</x-union-layout>
