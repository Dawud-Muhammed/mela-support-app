@php
    $isIndependent = $pathway === \App\Models\CampusCase::PATHWAY_INDEPENDENT;
    $preselectedCategory = old('category_id', request()->query('category', $categories->first()?->id));
    $initialIdentity = old('identity_mode', 'anonymous');
    $initialReporterType = old('reporter_type', 'student');
    $maxUploadKib = (int) (config('case-evidence.max_upload_kib') ?? 20480);
@endphp
<x-portal-layout :title="$isIndependent ? 'Independent BiT Report' : 'Report a Concern'">
    <div
        class="mx-auto max-w-4xl"
        x-data="{
            identityMode: '{{ $initialIdentity }}',
            reporterType: '{{ $initialReporterType }}',
            subject: @js(old('subject', '')),
            description: @js(old('description', '')),
            selectedCategory: '{{ $preselectedCategory }}',
            get progressPct() {
                let score = 20;
                if (this.selectedCategory) score += 20;
                if (this.subject.trim().length >= 4) score += 25;
                if (this.description.trim().length >= 10) score += 25;
                if (this.identityMode) score += 10;
                return Math.min(100, score);
            }
        }"
    >
        <!-- Header + Pathway Notice -->
        <div class="glass-card rounded-[2rem] p-6 sm:p-8 mb-6">
            @if ($isIndependent)
                <div class="mb-4 rounded-2xl border border-amber-300 bg-amber-50/95 p-4 text-amber-950">
                    <div class="flex items-start gap-3">
                        <x-icon name="shield-alert" class="h-5 w-5 text-amber-700 shrink-0 mt-0.5" />
                        <div>
                            <p class="text-sm font-bold">Independent BiT Oversight Pathway (Outside Students’ Union)</p>
                            <p class="mt-1 text-xs leading-relaxed text-amber-900">
                                Reports submitted here are hidden from Students’ Union members and routed strictly to Independent BiT Oversight.
                                Need to report a routine campus issue instead?
                                <a href="{{ route('report.create') }}" class="font-bold underline">Switch to standard campus reporting →</a>
                            </p>
                        </div>
                    </div>
                </div>
            @else
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200/70 bg-white/75 px-4 py-3 text-xs text-slate-700">
                    <span>No account needed. You will receive a private Case Reference and Access Code after submitting.</span>
                    <a href="{{ route('report.independent') }}" class="font-bold text-amber-800 hover:underline">
                        Complaint about the Students’ Union itself? →
                    </a>
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">
                        {{ $isIndependent ? 'Submit an Independent Oversight Concern' : 'Report a BiT Campus Concern' }}
                    </h1>
                    <p class="mt-1 text-sm text-adaptive-muted">
                        Tell us what happened. Dates, locations, and photo/video evidence are optional.
                    </p>
                </div>
                <div class="w-full sm:w-48">
                    <div class="flex justify-between text-[11px] font-bold uppercase tracking-wider text-adaptive-muted mb-1">
                        <span>Progress</span>
                        <span x-text="progressPct + '%'"></span>
                    </div>
                    <div class="h-2 w-full overflow-hidden rounded-full bg-slate-200/80">
                        <div class="h-full rounded-full bg-gradient-to-r from-[var(--bit-primary)] to-[var(--bit-accent)] transition-all duration-300" :style="`width: ${progressPct}%`"></div>
                    </div>
                </div>
            </div>
        </div>

        @if ($errors->any())
            <div class="mb-6 rounded-2xl border border-rose-300 bg-rose-50 p-4 text-sm text-rose-900" role="alert">
                <p class="font-bold">Please review the highlighted fields:</p>
                <ul class="mt-1.5 list-disc pl-5 space-y-0.5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('report.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            <input type="hidden" name="pathway" value="{{ $pathway }}">

            <!-- Step 1: Category -->
            <section class="glass-card rounded-[2rem] p-6 sm:p-8">
                <div class="surface-readable rounded-2xl p-5 sm:p-6 text-slate-900">
                    <h2 class="text-lg font-bold">1. What kind of concern is this?</h2>
                    <p class="mt-1 text-xs text-slate-500">Choose the closest option, or select “Other / I’m not sure”.</p>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($categories as $category)
                            <label class="relative cursor-pointer">
                                <input
                                    type="radio"
                                    name="category_id"
                                    value="{{ $category->id }}"
                                    x-model="selectedCategory"
                                    class="peer sr-only"
                                    required
                                >
                                <div class="h-full rounded-2xl border border-slate-200 bg-slate-50/70 p-4 transition-all duration-200 hover:border-sky-300 hover:bg-white peer-checked:border-sky-600 peer-checked:bg-sky-50/70 peer-checked:ring-2 peer-checked:ring-sky-500/30">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-white text-slate-800 shadow-sm">
                                            <x-icon :name="$category->icon ?: 'inbox'" class="h-4 w-4" />
                                        </span>
                                        @if($category->default_sensitive)
                                            <span class="rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-700">Restricted</span>
                                        @endif
                                    </div>
                                    <p class="mt-3 text-sm font-bold text-slate-900">{{ $category->name }}</p>
                                    <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ $category->description }}</p>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>
            </section>

            <!-- Step 2: What happened + Optional Context & Media -->
            <section class="glass-card rounded-[2rem] p-6 sm:p-8">
                <div class="surface-readable rounded-2xl p-5 sm:p-6 text-slate-900 space-y-5">
                    <div>
                        <h2 class="text-lg font-bold">2. What happened?</h2>
                        <p class="mt-1 text-xs text-slate-500">Describe the issue clearly so the reviewer knows which BiT office or record to check.</p>
                    </div>

                    <div>
                        <label for="subject" class="block text-sm font-semibold text-slate-800">Short summary <span class="text-rose-600">*</span></label>
                        <input
                            id="subject"
                            name="subject"
                            type="text"
                            x-model="subject"
                            required
                            maxlength="180"
                            placeholder="e.g., Lost student meal card at Main Cafeteria or Grade dispute in Software Engineering"
                            class="mt-1.5 w-full rounded-xl border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm focus:border-sky-500 focus:ring-sky-500"
                        >
                        @error('subject') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-semibold text-slate-800">Details of what happened <span class="text-rose-600">*</span></label>
                        <textarea
                            id="description"
                            name="description"
                            rows="5"
                            x-model="description"
                            required
                            maxlength="5000"
                            placeholder="Share relevant context, people or offices already contacted, and what outcome would help..."
                            class="mt-1.5 w-full rounded-xl border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm focus:border-sky-500 focus:ring-sky-500"
                        ></textarea>
                        @error('description') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="incident_date" class="block text-sm font-semibold text-slate-800">When did it happen? <span class="text-xs font-normal text-slate-400">(Optional)</span></label>
                            <input
                                id="incident_date"
                                name="incident_date"
                                type="date"
                                max="{{ now()->format('Y-m-d') }}"
                                value="{{ old('incident_date') }}"
                                class="mt-1.5 w-full rounded-xl border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 shadow-sm focus:border-sky-500 focus:ring-sky-500"
                            >
                        </div>

                        <div>
                            <label for="location" class="block text-sm font-semibold text-slate-800">Campus location <span class="text-xs font-normal text-slate-400">(Optional)</span></label>
                            <input
                                id="location"
                                name="location"
                                type="text"
                                value="{{ old('location') }}"
                                maxlength="180"
                                placeholder="e.g., Abay Dorm Block 3, Cafeteria, Library"
                                class="mt-1.5 w-full rounded-xl border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 shadow-sm focus:border-sky-500 focus:ring-sky-500"
                            >
                        </div>
                    </div>

                    <!-- Optional Image / Video Upload -->
                    <div data-upload-wrapper>
                        <label for="attachments" class="block text-sm font-semibold text-slate-800">
                            Photo or video evidence <span class="text-xs font-normal text-slate-400">(Optional · up to 3 files, max {{ round($maxUploadKib / 1024) }} MB each)</span>
                        </label>
                        <label for="attachments" class="mt-2 flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/70 px-4 py-6 text-center transition hover:border-sky-400 hover:bg-sky-50/40">
                            <x-icon name="upload" class="h-7 w-7 text-slate-400" />
                            <span class="mt-2 text-sm font-semibold text-slate-700">Click to attach photos or short video clips</span>
                            <span class="mt-1 text-xs text-slate-500">JPG, PNG, WebP, GIF, MP4, WebM, or MOV · Stored privately, never public</span>
                            <input
                                id="attachments"
                                name="attachments[]"
                                type="file"
                                multiple
                                accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime"
                                data-evidence-input
                                data-max-upload-kib="{{ $maxUploadKib }}"
                                class="sr-only"
                            >
                        </label>
                        <div data-upload-preview class="mt-2.5 flex flex-wrap gap-2"></div>
                        @error('attachments') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        @error('attachments.*') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    @if (!$isIndependent)
                        <label class="flex items-start gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-4 cursor-pointer">
                            <input
                                type="checkbox"
                                name="is_sensitive"
                                value="1"
                                {{ old('is_sensitive') ? 'checked' : '' }}
                                class="mt-0.5 rounded border-slate-300 text-rose-600 focus:ring-rose-500"
                            >
                            <div>
                                <p class="text-sm font-bold text-slate-900">Mark as sensitive / restricted visibility</p>
                                <p class="text-xs text-slate-600">Only authorized senior Union Leads will be able to open this report in the Union workspace.</p>
                            </div>
                        </label>
                    @endif
                </div>
            </section>

            <!-- Step 3: Anonymous vs Share My Details -->
            <section class="glass-card rounded-[2rem] p-6 sm:p-8">
                <div class="surface-readable rounded-2xl p-5 sm:p-6 text-slate-900">
                    <h2 class="text-lg font-bold">3. Your privacy preference</h2>
                    <p class="mt-1 text-xs text-slate-500">Report completely anonymously, or share optional details if you want direct contact from the reviewer.</p>

                    <input type="hidden" name="identity_mode" :value="identityMode">

                    <div class="mt-4">
                        <div class="glass-tabs" data-glass-tabs role="tablist" aria-label="Identity preference">
                            <div class="glass-tab-indicator" aria-hidden="true"></div>
                            <button
                                type="button"
                                role="tab"
                                class="glass-tab"
                                :data-active="identityMode === 'anonymous' ? 'true' : 'false'"
                                :aria-selected="identityMode === 'anonymous'"
                                @click="identityMode = 'anonymous'"
                            >
                                <x-icon name="lock" class="h-4 w-4" />
                                <span>Report anonymously</span>
                            </button>
                            <button
                                type="button"
                                role="tab"
                                class="glass-tab"
                                :data-active="identityMode === 'named' ? 'true' : 'false'"
                                :aria-selected="identityMode === 'named'"
                                @click="identityMode = 'named'"
                            >
                                <x-icon name="id-card" class="h-4 w-4" />
                                <span>Share my details</span>
                            </button>
                        </div>
                    </div>

                    <div x-show="identityMode === 'anonymous'" x-transition class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 text-xs text-emerald-950">
                        <strong>Anonymous mode active:</strong> No name, ID number, department, or personal contact will be stored. You can still follow updates and reply using your private Case Reference and Access Code.
                    </div>

                    <div x-show="identityMode === 'named'" x-transition x-cloak class="mt-5 space-y-4 border-t border-slate-100 pt-5">
                        <div>
                            <span class="block text-sm font-semibold text-slate-800 mb-2">I am a BiT</span>
                            <div class="inline-flex gap-3">
                                <label class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm font-semibold cursor-pointer">
                                    <input type="radio" name="reporter_type" value="student" x-model="reporterType" class="text-sky-600 focus:ring-sky-500">
                                    <span>Student</span>
                                </label>
                                <label class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm font-semibold cursor-pointer">
                                    <input type="radio" name="reporter_type" value="staff" x-model="reporterType" class="text-sky-600 focus:ring-sky-500">
                                    <span>Staff Member</span>
                                </label>
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="reporter_name" class="block text-sm font-semibold text-slate-800">Full name <span class="text-xs font-normal text-slate-400">(Optional)</span></label>
                                <input id="reporter_name" name="reporter_name" type="text" value="{{ old('reporter_name') }}" maxlength="120" placeholder="Your name" class="mt-1.5 w-full rounded-xl border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900">
                            </div>

                            <div>
                                <label for="reporter_id_number" class="block text-sm font-semibold text-slate-800">
                                    <span x-text="reporterType === 'student' ? 'Student ID Number (7 digits)' : 'Staff ID Number'"></span>
                                    <span class="text-xs font-normal text-slate-400">(Optional)</span>
                                </label>
                                <input
                                    id="reporter_id_number"
                                    name="reporter_id_number"
                                    type="text"
                                    value="{{ old('reporter_id_number') }}"
                                    data-student-id-input
                                    :disabled="identityMode !== 'named'"
                                    class="mt-1.5 w-full rounded-xl border-slate-300 bg-white px-4 py-2.5 text-sm font-mono text-slate-900"
                                >
                                <p data-student-id-hint class="mt-1.5 text-xs text-slate-500">
                                    Optional. For BiT students, enter exactly 7 numbers (no letters or symbols).
                                </p>
                                @error('reporter_id_number') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="reporter_department" class="block text-sm font-semibold text-slate-800">Department / Faculty <span class="text-xs font-normal text-slate-400">(Optional)</span></label>
                                <input id="reporter_department" name="reporter_department" type="text" value="{{ old('reporter_department') }}" maxlength="120" placeholder="e.g., Faculty of Computing" class="mt-1.5 w-full rounded-xl border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900">
                            </div>

                            <div>
                                <label for="reporter_contact" class="block text-sm font-semibold text-slate-800">Safe way to contact you <span class="text-xs font-normal text-slate-400">(Optional)</span></label>
                                <input id="reporter_contact" name="reporter_contact" type="text" value="{{ old('reporter_contact') }}" maxlength="180" placeholder="Phone, email, or Telegram + safe hours" class="mt-1.5 w-full rounded-xl border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900">
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Submit Bar -->
            <div class="flex flex-wrap items-center justify-between gap-4">
                <a href="{{ route('landing') }}" class="glass-btn glass-btn-tinted px-5 py-3 text-sm">Cancel</a>
                <button type="submit" data-glass-lens class="glass-btn glass-btn-primary px-8 py-3.5 text-base">
                    <span>{{ $isIndependent ? 'Submit Independent Report' : 'Submit Report' }}</span>
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </button>
            </div>
        </form>
    </div>
</x-portal-layout>
