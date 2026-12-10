@php
    $steps = [
        \App\Models\CampusCase::STATUS_NEW => 'New',
        \App\Models\CampusCase::STATUS_UNDER_REVIEW => 'Under review',
        \App\Models\CampusCase::STATUS_SENT_TO_OFFICE => 'Sent to office',
        \App\Models\CampusCase::STATUS_WAITING_FOR_INFO => 'Waiting for info',
        \App\Models\CampusCase::STATUS_RESOLVED => 'Resolved',
    ];
    $maxUploadKib = (int) (config('case-evidence.max_upload_kib') ?? 20480);
@endphp
<x-portal-layout :title="'Track '.$case->reference">
    <div class="mx-auto max-w-5xl space-y-6">
        <!-- Top Case Header -->
        <div class="glass-card rounded-[2rem] p-6 sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="rounded-xl bg-slate-900 px-3 py-1 font-mono text-xs font-bold text-white">{{ $case->reference }}</span>
                        <x-status-badge :status="$case->status" />
                        @if($case->pathway === 'independent')
                            <span class="rounded-full border border-amber-300 bg-amber-100 px-3 py-1 text-xs font-bold text-amber-900">Independent Oversight</span>
                        @endif
                    </div>
                    <h1 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $case->subject }}</h1>
                    <p class="mt-1 text-xs text-adaptive-muted">
                        Category: <strong>{{ $case->category?->name ?? 'General' }}</strong> ·
                        Submitted {{ $case->created_at->format('M j, Y · g:i A') }}
                    </p>
                </div>

                <form action="{{ route('track.forget', ['case' => $case->reference]) }}" method="POST">
                    @csrf
                    <button type="submit" class="glass-btn glass-btn-tinted px-4 py-2 text-xs font-bold">
                        <x-icon name="lock" class="h-3.5 w-3.5" />
                        <span>Lock Tracker</span>
                    </button>
                </form>
            </div>

            <!-- Visual Progress Steps -->
            <div class="mt-6 grid gap-2 sm:grid-cols-5">
                @foreach ($steps as $key => $label)
                    @php
                        $isCurrent = $case->status === $key;
                    @endphp
                    <div class="rounded-xl border px-3 py-2.5 text-center text-xs font-bold transition {{ $isCurrent ? 'border-sky-600 bg-sky-600 text-white shadow-sm' : 'border-slate-200/80 bg-white/70 text-slate-600' }}">
                        {{ $label }}
                    </div>
                @endforeach
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-[1.35fr_0.65fr]">
            <!-- Left: Report Summary + Public Updates + Reply -->
            <div class="space-y-6">
                <section class="glass-card rounded-[2rem] p-6">
                    <div class="surface-readable rounded-2xl p-5 text-slate-900">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-400">Submitted Summary</h2>
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-800">{{ $case->description }}</p>

                        <div class="mt-4 flex flex-wrap gap-4 border-t border-slate-100 pt-3 text-xs text-slate-500">
                            @if($case->incident_date)
                                <span><strong>Incident date:</strong> {{ $case->incident_date->format('M j, Y') }}</span>
                            @endif
                            @if($case->location)
                                <span><strong>Location:</strong> {{ $case->location }}</span>
                            @endif
                        </div>

                        @if($case->attachments->isNotEmpty())
                            <div class="mt-5 border-t border-slate-100 pt-4">
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Private Evidence Files</p>
                                <div class="mt-2.5 grid gap-3 sm:grid-cols-2">
                                    @foreach ($case->attachments as $attachment)
                                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                                            @if($attachment->isImage())
                                                <a href="{{ route('attachments.show', $attachment) }}" target="_blank" class="block overflow-hidden rounded-lg">
                                                    <img src="{{ route('attachments.show', $attachment) }}" alt="{{ $attachment->original_name }}" class="h-36 w-full object-cover">
                                                </a>
                                            @elseif($attachment->isVideo())
                                                <video controls preload="metadata" class="h-36 w-full rounded-lg bg-black">
                                                    <source src="{{ route('attachments.show', $attachment) }}" type="{{ $attachment->mime_type }}">
                                                </video>
                                            @endif
                                            <div class="mt-2 flex items-center justify-between gap-2 text-xs">
                                                <span class="truncate font-semibold text-slate-700">{{ $attachment->original_name }}</span>
                                                <a href="{{ route('attachments.show', $attachment) }}" target="_blank" class="font-bold text-sky-700 hover:underline shrink-0">Open</a>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </section>

                <!-- Official Public Updates -->
                <section class="glass-card rounded-[2rem] p-6">
                    <div class="surface-readable rounded-2xl p-5 text-slate-900">
                        <h2 class="text-lg font-bold">Official Updates &amp; Follow-up Thread</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Only official reviewer updates and your replies appear here.</p>

                        <div class="mt-4 space-y-3">
                            @foreach ($case->publicUpdates as $update)
                                <div class="rounded-2xl border p-4 {{ $update->author_role === 'reporter' ? 'border-sky-200 bg-sky-50/60 ml-4' : 'border-slate-200 bg-slate-50/70' }}">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <span class="font-bold text-slate-800">
                                            @if($update->author_role === 'reporter')
                                                You (Reporter)
                                            @elseif($update->author_role === 'system')
                                                Mela Support System
                                            @else
                                                {{ $update->user?->name ?? 'Students’ Union Reviewer' }}
                                            @endif
                                        </span>
                                        <span class="text-slate-400">{{ $update->created_at->format('M j, Y · g:i A') }}</span>
                                    </div>
                                    @if($update->status_to)
                                        <p class="mt-1 text-[11px] font-bold uppercase tracking-wider text-indigo-700">
                                            Status → {{ \App\Models\CampusCase::STATUSES[$update->status_to] ?? $update->status_to }}
                                        </p>
                                    @endif
                                    <p class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $update->body }}</p>
                                </div>
                            @endforeach
                        </div>

                        <!-- Add Additional Information -->
                        <form action="{{ route('track.updates.store', ['case' => $case->reference]) }}" method="POST" enctype="multipart/form-data" class="mt-6 border-t border-slate-100 pt-5 space-y-4">
                            @csrf
                            <div>
                                <label for="body" class="block text-sm font-bold text-slate-800">Add information or respond to the reviewer</label>
                                <textarea id="body" name="body" rows="3" required maxlength="3000" placeholder="Share additional details or answer a follow-up question..." class="mt-1.5 w-full rounded-xl border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900"></textarea>
                                @error('body') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div data-upload-wrapper>
                                <label for="track_attachments" class="block text-xs font-semibold text-slate-600">Attach additional photo/video (optional)</label>
                                <input
                                    id="track_attachments"
                                    name="attachments[]"
                                    type="file"
                                    multiple
                                    accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime"
                                    data-evidence-input
                                    data-max-upload-kib="{{ $maxUploadKib }}"
                                    class="mt-1 block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"
                                >
                                <div data-upload-preview class="mt-2 flex flex-wrap gap-2"></div>
                            </div>

                            <button type="submit" data-glass-lens class="glass-btn glass-btn-primary px-5 py-2.5 text-sm">
                                Send Follow-up
                            </button>
                        </form>
                    </div>
                </section>
            </div>

            <!-- Right: Case Handling Status -->
            <aside class="space-y-6">
                <div class="glass-card rounded-[2rem] p-6">
                    <div class="surface-readable rounded-2xl p-5 text-slate-900 space-y-4">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-400">Handling &amp; Referral</h2>

                        <div>
                            <p class="text-xs font-semibold text-slate-500">Assigned Reviewer</p>
                            <p class="mt-0.5 text-sm font-bold text-slate-900">
                                {{ $case->assignedUser ? $case->assignedUser->name.' ('.$case->assignedUser->title.')' : 'Awaiting Union assignment' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-semibold text-slate-500">Office / Person Contacted</p>
                            <p class="mt-0.5 text-sm font-bold text-slate-900">
                                {{ $case->referred_office ?: 'Not yet referred externally' }}
                            </p>
                            @if($case->referred_contact)
                                <p class="text-xs text-slate-600">Contact: {{ $case->referred_contact }}</p>
                            @endif
                        </div>

                        <div>
                            <p class="text-xs font-semibold text-slate-500">Next Follow-up Scheduled</p>
                            <p class="mt-0.5 text-sm font-bold text-slate-900">
                                {{ $case->next_follow_up_at ? $case->next_follow_up_at->format('M j, Y · g:i A') : 'Not scheduled yet' }}
                            </p>
                        </div>

                        @if($case->status === \App\Models\CampusCase::STATUS_RESOLVED && $case->resolution_summary)
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3.5">
                                <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">Confirmed Outcome</p>
                                <p class="mt-1 text-sm text-emerald-950">{{ $case->resolution_summary }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </aside>
        </div>
    </div>
</x-portal-layout>
