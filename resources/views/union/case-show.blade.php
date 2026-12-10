<x-union-layout :title="'Case '.$case->reference" :subtitle="$case->category?->name ?? 'Casework Detail'">
    <div class="space-y-6">
        <!-- Breadcrumb & Header -->
        <div class="glass-card rounded-[2rem] p-6 sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <a href="{{ route('union.cases.index') }}" class="text-xs font-bold uppercase tracking-wider text-sky-700 hover:underline">
                        ← Back to Inbox
                    </a>
                    <div class="mt-3 flex flex-wrap items-center gap-2.5">
                        <span class="rounded-xl bg-slate-900 px-3 py-1 font-mono text-xs font-bold text-white">{{ $case->reference }}</span>
                        <x-status-badge :status="$case->status" />
                        @if($case->is_sensitive)
                            <span class="rounded-full border border-rose-300 bg-rose-100 px-3 py-1 text-xs font-bold text-rose-900">Restricted / Sensitive</span>
                        @endif
                        @if($case->pathway === 'independent')
                            <span class="rounded-full border border-amber-300 bg-amber-100 px-3 py-1 text-xs font-bold text-amber-900">Independent Oversight</span>
                        @endif
                    </div>
                    <h1 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $case->subject }}</h1>
                    <p class="mt-1 text-xs text-adaptive-muted">
                        {{ $case->category?->name ?? 'General' }} · Received {{ $case->created_at->format('M j, Y · g:i A') }}
                    </p>
                </div>

                <!-- Telegram Alert Status & Retry -->
                <div class="rounded-2xl border border-slate-200/80 bg-white/85 px-4 py-3 text-xs text-slate-800">
                    <div class="flex items-center gap-2">
                        <span class="font-bold">Telegram Alert:</span>
                        @if($case->telegram_status === \App\Models\CampusCase::TELEGRAM_SENT)
                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 font-bold text-emerald-800">Sent</span>
                        @elseif($case->telegram_status === \App\Models\CampusCase::TELEGRAM_FAILED)
                            <span class="rounded-full bg-rose-100 px-2.5 py-0.5 font-bold text-rose-800">Failed ({{ $case->telegram_attempts }} tries)</span>
                        @elseif($case->telegram_status === \App\Models\CampusCase::TELEGRAM_PENDING)
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 font-bold text-amber-800">Pending</span>
                        @else
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-semibold text-slate-600">N/A</span>
                        @endif
                    </div>
                    @if($case->telegram_last_error)
                        <p class="mt-1 max-w-xs text-[11px] text-rose-700">{{ $case->telegram_last_error }}</p>
                    @endif
                    @if(in_array($case->telegram_status, [\App\Models\CampusCase::TELEGRAM_FAILED, \App\Models\CampusCase::TELEGRAM_PENDING], true))
                        <form action="{{ route('union.cases.retry-telegram', ['case' => $case->reference]) }}" method="POST" class="mt-2">
                            @csrf
                            <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-slate-700 transition">
                                Retry Telegram Alert
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-[1.25fr_0.75fr]">
            <!-- Left: Report Narrative, Reporter Info, Evidence, Timeline -->
            <div class="space-y-6">
                <section class="glass-card rounded-[2rem] p-6">
                    <div class="surface-readable rounded-2xl p-6 text-slate-900 space-y-5">
                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Report Details</h2>
                            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-800">{{ $case->description }}</p>
                        </div>

                        <div class="grid gap-4 border-t border-slate-100 pt-4 sm:grid-cols-2 text-xs">
                            <div>
                                <p class="font-bold text-slate-500">Incident Date</p>
                                <p class="mt-0.5 font-semibold text-slate-900">{{ $case->incident_date ? $case->incident_date->format('M j, Y') : 'Not provided' }}</p>
                            </div>
                            <div>
                                <p class="font-bold text-slate-500">Campus Location</p>
                                <p class="mt-0.5 font-semibold text-slate-900">{{ $case->location ?: 'Not provided' }}</p>
                            </div>
                        </div>

                        <!-- Reporter Identity -->
                        <div class="border-t border-slate-100 pt-4">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Reporter Identity</h3>
                            @if($case->is_anonymous)
                                <p class="mt-2 inline-flex items-center gap-2 rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700">
                                    <x-icon name="lock" class="h-3.5 w-3.5" />
                                    <span>Submitted anonymously — communicate via official public updates below.</span>
                                </p>
                            @else
                                <div class="mt-2 grid gap-3 sm:grid-cols-2 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs">
                                    <div><span class="text-slate-500">Role:</span> <strong class="capitalize">{{ $case->reporter_type ?: 'Student' }}</strong></div>
                                    <div><span class="text-slate-500">Name:</span> <strong>{{ $case->reporter_name ?: 'Not shared' }}</strong></div>
                                    <div><span class="text-slate-500">ID Number:</span> <strong class="font-mono">{{ $case->reporter_id_number ?: 'Not shared' }}</strong></div>
                                    <div><span class="text-slate-500">Department:</span> <strong>{{ $case->reporter_department ?: 'Not shared' }}</strong></div>
                                    <div class="sm:col-span-2"><span class="text-slate-500">Safe contact:</span> <strong>{{ $case->reporter_contact ?: 'Not shared' }}</strong></div>
                                </div>
                            @endif
                        </div>

                        <!-- Private Attachments -->
                        @if($case->attachments->isNotEmpty())
                            <div class="border-t border-slate-100 pt-4">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Private Evidence Attachments</h3>
                                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                    @foreach ($case->attachments as $attachment)
                                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                                            @if($attachment->isImage())
                                                <a href="{{ route('attachments.show', $attachment) }}" target="_blank" class="block overflow-hidden rounded-lg">
                                                    <img src="{{ route('attachments.show', $attachment) }}" alt="{{ $attachment->original_name }}" class="h-40 w-full object-cover">
                                                </a>
                                            @elseif($attachment->isVideo())
                                                <video controls preload="metadata" class="h-40 w-full rounded-lg bg-black">
                                                    <source src="{{ route('attachments.show', $attachment) }}" type="{{ $attachment->mime_type }}">
                                                </video>
                                            @endif
                                            <div class="mt-2 flex items-center justify-between gap-2 text-xs">
                                                <span class="truncate font-semibold text-slate-700">{{ $attachment->original_name }} ({{ $attachment->formattedSize() }})</span>
                                                <a href="{{ route('attachments.show', $attachment) }}" target="_blank" class="font-bold text-sky-700 hover:underline shrink-0">Download</a>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </section>

                <!-- Case Activity & Notes Timeline -->
                <section class="glass-card rounded-[2rem] p-6">
                    <div class="surface-readable rounded-2xl p-6 text-slate-900">
                        <h2 class="text-lg font-bold">Case Timeline, Public Updates &amp; Internal Notes</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Internal notes are strictly hidden from the reporter’s private tracker.</p>

                        <div class="mt-4 space-y-3">
                            @foreach ($case->updates as $update)
                                <div class="rounded-2xl border p-4 {{ $update->is_internal ? 'border-amber-300 bg-amber-50/75' : ($update->author_role === 'reporter' ? 'border-sky-200 bg-sky-50/60' : 'border-slate-200 bg-slate-50') }}">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-slate-900">
                                                @if($update->author_role === 'reporter')
                                                    Reporter
                                                @elseif($update->author_role === 'system')
                                                    System
                                                @else
                                                    {{ $update->user?->name ?? 'Union Reviewer' }}
                                                @endif
                                            </span>
                                            @if($update->is_internal)
                                                <span class="rounded-full bg-amber-200 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-amber-950">Internal Only</span>
                                            @else
                                                <span class="rounded-full bg-sky-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-sky-900">Reporter Visible</span>
                                            @endif
                                        </div>
                                        <span class="text-slate-400">{{ $update->created_at->format('M j, Y · g:i A') }}</span>
                                    </div>

                                    @if($update->status_to)
                                        <p class="mt-1 text-[11px] font-bold uppercase tracking-wider text-indigo-700">
                                            Status changed {{ $update->status_from ? (\App\Models\CampusCase::STATUSES[$update->status_from] ?? $update->status_from).' → ' : '→ ' }}{{ \App\Models\CampusCase::STATUSES[$update->status_to] ?? $update->status_to }}
                                        </p>
                                    @endif

                                    <p class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-slate-800">{{ $update->body }}</p>
                                </div>
                            @endforeach
                        </div>

                        <!-- Post Reporter Update or Internal Note -->
                        <form
                            action="{{ route('union.cases.notes.store', ['case' => $case->reference]) }}"
                            method="POST"
                            enctype="multipart/form-data"
                            class="mt-6 border-t border-slate-100 pt-5 space-y-4"
                            x-data="{ visibility: 'public' }"
                        >
                            @csrf
                            <input type="hidden" name="visibility" :value="visibility">

                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <h3 class="text-sm font-bold text-slate-900">Add a Note or Update</h3>
                                <div class="glass-tabs" data-glass-tabs>
                                    <div class="glass-tab-indicator" aria-hidden="true"></div>
                                    <button type="button" class="glass-tab" :data-active="visibility === 'public' ? 'true' : 'false'" @click="visibility = 'public'">
                                        Reporter-Visible Update
                                    </button>
                                    <button type="button" class="glass-tab" :data-active="visibility === 'internal' ? 'true' : 'false'" @click="visibility = 'internal'">
                                        Internal Union Note
                                    </button>
                                </div>
                            </div>

                            <div x-show="visibility === 'internal'" x-cloak class="rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs text-amber-900">
                                <strong>Private internal note:</strong> Only authorized reviewers see this. Never visible on the reporter tracker.
                            </div>

                            <textarea
                                name="body"
                                rows="3"
                                required
                                maxlength="3000"
                                :placeholder="visibility === 'internal' ? 'Internal coordination notes, phone call summary, or follow-up details...' : 'Write a clear update for the reporter...'"
                                class="w-full rounded-xl border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900"
                            ></textarea>

                            <div x-show="visibility === 'public'">
                                <label class="block text-xs font-semibold text-slate-600">Optional response file (image/video)</label>
                                <input type="file" name="attachments[]" multiple accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime" class="mt-1 block w-full text-xs text-slate-600">
                            </div>

                            <button type="submit" data-glass-lens class="glass-btn glass-btn-primary px-5 py-2.5 text-sm">
                                <span x-text="visibility === 'internal' ? 'Save Internal Note' : 'Post Reporter Update'"></span>
                            </button>
                        </form>
                    </div>
                </section>
            </div>

            <!-- Right: Casework, Manual Referral & Status Form -->
            <aside class="space-y-6">
                <div class="glass-card rounded-[2rem] p-6">
                    <div class="surface-readable rounded-2xl p-6 text-slate-900">
                        <h2 class="text-lg font-bold">Casework &amp; Manual Referral</h2>
                        <p class="mt-1 text-xs text-slate-500">
                            Update status, record which BiT office or staff member was contacted outside Mela, and schedule follow-up.
                        </p>

                        <form action="{{ route('union.cases.update', ['case' => $case->reference]) }}" method="POST" class="mt-5 space-y-4" x-data="{ statusVal: '{{ old('status', $case->status) }}' }">
                            @csrf
                            @method('PATCH')

                            <div>
                                <label for="status" class="block text-xs font-bold uppercase tracking-wider text-slate-600">Case Status</label>
                                <select id="status" name="status" x-model="statusVal" class="mt-1.5 w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-900">
                                    @foreach (\App\Models\CampusCase::STATUSES as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="assigned_to" class="block text-xs font-bold uppercase tracking-wider text-slate-600">Handling Reviewer</label>
                                <select id="assigned_to" name="assigned_to" class="mt-1.5 w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                                    <option value="">Unassigned</option>
                                    @foreach ($assignableUsers as $member)
                                        <option value="{{ $member->id }}" @selected((string) old('assigned_to', $case->assigned_to) === (string) $member->id)>
                                            {{ $member->name }} ({{ $member->title ?: $member->roleLabel() }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="referred_office" class="block text-xs font-bold uppercase tracking-wider text-slate-600">Office Contacted (Manual Referral)</label>
                                <input id="referred_office" name="referred_office" type="text" value="{{ old('referred_office', $case->referred_office) }}" placeholder="e.g. Registrar Office / Cafeteria Head" class="mt-1.5 w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                            </div>

                            <div>
                                <label for="referred_contact" class="block text-xs font-bold uppercase tracking-wider text-slate-600">Staff Person Contacted</label>
                                <input id="referred_contact" name="referred_contact" type="text" value="{{ old('referred_contact', $case->referred_contact) }}" placeholder="e.g. Ato Kebede (Room 204)" class="mt-1.5 w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                            </div>

                            <div>
                                <label for="next_follow_up_at" class="block text-xs font-bold uppercase tracking-wider text-slate-600">Next Follow-up Due</label>
                                <input id="next_follow_up_at" name="next_follow_up_at" type="datetime-local" value="{{ old('next_follow_up_at', $case->next_follow_up_at?->format('Y-m-d\TH:i')) }}" class="mt-1.5 w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                            </div>

                            <div x-show="statusVal === 'resolved'" x-cloak>
                                <label for="resolution_summary" class="block text-xs font-bold uppercase tracking-wider text-emerald-700">Confirmed Outcome Summary *</label>
                                <textarea id="resolution_summary" name="resolution_summary" rows="3" placeholder="Summarize the confirmed resolution..." class="mt-1.5 w-full rounded-xl border-emerald-300 bg-emerald-50/40 px-3.5 py-2.5 text-sm text-slate-900">{{ old('resolution_summary', $case->resolution_summary) }}</textarea>
                                @error('resolution_summary') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="public_note" class="block text-xs font-bold uppercase tracking-wider text-slate-600">Public Status Message <span class="font-normal text-slate-400">(Optional)</span></label>
                                <textarea id="public_note" name="public_note" rows="2" placeholder="Optional message shown to the reporter alongside this update..." class="mt-1.5 w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900">{{ old('public_note') }}</textarea>
                            </div>

                            <button type="submit" data-glass-lens class="glass-btn glass-btn-primary w-full py-3 text-sm">
                                Save Casework Update
                            </button>
                        </form>

                        @if($case->resolved_at)
                            <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-900">
                                Resolved {{ $case->resolved_at->format('M j, Y · g:i A') }}
                                @if($case->resolvedByUser) by <strong>{{ $case->resolvedByUser->name }}</strong> @endif
                            </div>
                        @endif
                    </div>
                </div>
            </aside>
        </div>
    </div>
</x-union-layout>
