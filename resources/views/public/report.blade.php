@php
    $oldText = static function (string $field): string {
        $value = old($field);

        return is_scalar($value) ? (string) $value : '';
    };

    $isIndependent = $pathway === \App\Models\CampusCase::PATHWAY_INDEPENDENT;
    $preselectedCategory = old('category_id', request()->query('category', $categories->first()?->id));
    $initialCategory = is_scalar($preselectedCategory)
        ? (string) $categories->firstWhere('id', $preselectedCategory)?->id
        : '';
    $initialIdentity = old('identity_mode') === 'named' ? 'named' : 'anonymous';
    $initialReporterType = old('reporter_type') === 'staff' ? 'staff' : 'student';
    $initialSubject = $oldText('subject');
    $initialDescription = $oldText('description');
    $maxUploadKib = (int) (config('case-evidence.max_upload_kib') ?? 20480);
@endphp
<x-portal-layout :title="$isIndependent ? 'Independent BiT Report' : 'Report a Concern'">
    <div
        class="mx-auto max-w-6xl"
        x-data="{
            identityMode: @js($initialIdentity),
            reporterType: @js($initialReporterType),
            selectedCategory: @js($initialCategory),
            subject: @js($initialSubject),
            description: @js($initialDescription),
            get completedFields() {
                return Number(Boolean(this.selectedCategory))
                    + Number(this.subject.trim().length >= 4)
                    + Number(this.description.trim().length >= 10);
            },
            get resemblesPortalCopy() {
                const details = this.description.toLowerCase().replace(/\s+/g, ' ');
                const portalPhrases = [
                    /skip to main content/,
                    /choose the closest (match|option)/,
                    /privacy preference/,
                    /mark as sensitive/,
                    /report a bit campus concern/,
                ];

                return portalPhrases.filter((phrase) => phrase.test(details)).length >= 3;
            }
        }"
    >
        <header class="mb-7 sm:mb-9">
            <div class="flex items-center gap-2 text-sm font-semibold text-[var(--accent-ink)]">
                <x-icon :name="$isIndependent ? 'shield-alert' : 'shield'" class="h-4 w-4" />
                <span>{{ $isIndependent ? 'Independent BiT Oversight' : 'Private campus reporting' }}</span>
            </div>
            <h1 class="mt-3 max-w-3xl text-3xl font-bold tracking-tight sm:text-4xl">
                {{ $isIndependent ? 'Submit an independent concern' : 'Report a BiT campus concern' }}
            </h1>
            <p class="text-muted mt-3 max-w-2xl text-sm leading-relaxed sm:text-base">
                Tell us what happened. You can include dates, locations, and photo or video evidence. No account is needed.
            </p>
        </header>

        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-[var(--line)] bg-[var(--danger-soft)] p-4 text-sm text-[var(--danger-ink)]" role="alert">
                <p class="font-semibold">Review these fields and try again.</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_17rem] lg:gap-7">
            <aside class="space-y-3 lg:sticky lg:top-24 lg:col-start-2 lg:row-start-1" aria-label="Reporting guidance">
                <div class="panel p-4 sm:p-5">
                    <div class="flex items-start gap-3">
                        <x-icon :name="$isIndependent ? 'shield-alert' : 'lock'" class="mt-0.5 h-5 w-5 shrink-0 text-[var(--accent-ink)]" />
                        <div class="min-w-0">
                            @if ($isIndependent)
                                <h2 class="text-sm font-bold">Outside the Students’ Union</h2>
                                <p class="text-muted mt-1 text-sm leading-relaxed">Only Independent BiT Oversight can review reports submitted through this form.</p>
                                <a href="{{ route('report.create') }}" class="mt-3 inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-[var(--accent-ink)] hover:underline">
                                    Use standard reporting
                                    <x-icon name="arrow-right" class="h-3.5 w-3.5 shrink-0" />
                                </a>
                            @else
                                <h2 class="text-sm font-bold">Track your report privately</h2>
                                <p class="text-muted mt-1 text-sm leading-relaxed">After submitting, save your Case Reference and Private Access Code to check for updates and reply.</p>
                                <a href="{{ route('report.independent') }}" class="mt-3 inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-[var(--accent-ink)] hover:underline">
                                    Concern about the Union?
                                    <x-icon name="arrow-right" class="h-3.5 w-3.5 shrink-0" />
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="panel hidden p-5 lg:block" x-cloak>
                    <div class="flex items-center justify-between gap-2 text-sm">
                        <span id="report-progress-label" class="font-semibold">Required fields</span>
                        <span class="text-muted font-medium tabular-nums" x-text="completedFields + ' of 3'"></span>
                    </div>
                    <div
                        class="mt-3 h-1.5 overflow-hidden rounded-full bg-[var(--surface-subtle)]"
                        role="progressbar"
                        aria-labelledby="report-progress-label"
                        aria-valuemin="0"
                        aria-valuemax="3"
                        :aria-valuenow="completedFields"
                    >
                        <div class="h-full rounded-full bg-[var(--accent)] transition-[width] duration-200" :style="'width: ' + (completedFields / 3 * 100) + '%'"></div>
                    </div>
                </div>
            </aside>

            <form action="{{ route('report.store') }}" method="POST" enctype="multipart/form-data" class="min-w-0 space-y-4 lg:col-start-1 lg:row-start-1">
                @csrf
                <input type="hidden" name="pathway" value="{{ $pathway }}">

                <fieldset class="panel min-w-0 p-4 sm:p-6" aria-describedby="category-help @error('category_id') category-error @enderror">
                    <legend class="sr-only">Concern category</legend>
                    <div class="flex items-start gap-3">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-[var(--accent-soft)] text-[var(--accent-ink)]">
                            <x-icon name="inbox" class="h-4 w-4" />
                        </span>
                        <div>
                            <h2 class="text-lg font-bold">Concern category</h2>
                            <p id="category-help" class="text-muted mt-0.5 text-sm">Choose the closest match, or select “Other / I’m not sure”.</p>
                        </div>
                    </div>
                    <div class="mt-4 grid gap-2.5 sm:grid-cols-2">
                        @forelse ($categories as $category)
                            <label class="relative min-w-0 cursor-pointer">
                                <input
                                    type="radio"
                                    name="category_id"
                                    value="{{ $category->id }}"
                                    x-model="selectedCategory"
                                    @checked($initialCategory === (string) $category->id)
                                    class="peer sr-only"
                                    required
                                >
                                <span class="block h-full rounded-xl border border-[var(--line)] bg-[var(--surface)] p-3 transition-colors hover:border-[var(--accent)] hover:bg-[var(--surface-subtle)] peer-checked:border-[var(--accent)] peer-checked:bg-[var(--accent-soft)] peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[var(--accent)] sm:p-4">
                                    <span class="flex items-start gap-3">
                                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-[var(--surface-subtle)] text-[var(--accent-ink)]">
                                            <x-icon :name="$category->icon ?: 'inbox'" class="h-4 w-4" />
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block break-words pr-4 text-sm font-semibold leading-snug">{{ $category->name }}</span>
                                            <span class="text-muted mt-1 block break-words text-xs leading-relaxed">{{ $category->description }}</span>
                                            @if ($category->default_sensitive)
                                                <span class="mt-2 inline-flex rounded-md bg-[var(--danger-soft)] px-2 py-0.5 text-xs font-semibold text-[var(--danger-ink)]">Restricted</span>
                                            @endif
                                        </span>
                                    </span>
                                </span>
                                <span aria-hidden="true" class="pointer-events-none absolute right-3 top-3.5 grid h-4 w-4 place-items-center rounded-full border border-[var(--line)] bg-[var(--surface)] peer-checked:border-[var(--accent)] peer-checked:bg-[var(--accent)] peer-checked:[&>svg]:opacity-100 sm:right-4 sm:top-4">
                                    <x-icon name="check" class="h-3 w-3 text-white opacity-0" />
                                </span>
                            </label>
                        @empty
                            <p class="text-muted text-sm sm:col-span-2">No report categories are currently available.</p>
                        @endforelse
                    </div>
                    @error('category_id') <p id="category-error" class="mt-2 text-sm text-[var(--danger-ink)]">{{ $message }}</p> @enderror
                </fieldset>

                <section class="panel p-4 sm:p-6" aria-labelledby="report-details-heading">
                    <div class="mb-5 flex items-start gap-3">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-[var(--accent-soft)] text-[var(--accent-ink)]">
                            <x-icon name="book" class="h-4 w-4" />
                        </span>
                        <div>
                            <h2 id="report-details-heading" class="text-lg font-bold">What happened?</h2>
                            <p class="text-muted mt-0.5 text-sm">Give the reviewer enough context to understand your concern.</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label for="subject" class="field-label">Short summary <span class="text-[var(--danger-ink)]">*</span></label>
                            <input
                                id="subject"
                                name="subject"
                                type="text"
                                x-model="subject"
                                value="{{ $initialSubject }}"
                                required
                                minlength="4"
                                maxlength="180"
                                placeholder="e.g., Lost meal card at the main cafeteria"
                                class="field-control mt-1.5"
                                @error('subject') aria-invalid="true" aria-describedby="subject-error" @enderror
                            >
                            @error('subject') <p id="subject-error" class="mt-2 text-sm text-[var(--danger-ink)]">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="description" class="field-label">Details <span class="text-[var(--danger-ink)]">*</span></label>
                            <textarea
                                id="description"
                                name="description"
                                rows="5"
                                x-model="description"
                                required
                                minlength="10"
                                maxlength="5000"
                                placeholder="Describe what happened, who you have already contacted, and what outcome would help."
                                class="field-control mt-1.5"
                                aria-describedby="description-paste-note @error('description') description-error @enderror"
                                @error('description') aria-invalid="true" @enderror
                            >{{ $initialDescription }}</textarea>
                            <p
                                id="description-paste-note"
                                class="mt-2 text-sm text-[var(--accent-ink)] empty:mt-0"
                                role="status"
                                x-text="resemblesPortalCopy ? 'This looks like text copied from the portal. Check that your details describe what happened before submitting.' : ''"
                            ></p>
                            @error('description') <p id="description-error" class="mt-2 text-sm text-[var(--danger-ink)]">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="min-w-0">
                                <label for="incident_date" class="field-label">Incident date <span class="text-muted font-normal">(optional)</span></label>
                                <input
                                    id="incident_date"
                                    name="incident_date"
                                    type="date"
                                    max="{{ now()->format('Y-m-d') }}"
                                    value="{{ $oldText('incident_date') }}"
                                    class="field-control mt-1.5"
                                    @error('incident_date') aria-invalid="true" aria-describedby="incident-date-error" @enderror
                                >
                                @error('incident_date') <p id="incident-date-error" class="mt-2 text-sm text-[var(--danger-ink)]">{{ $message }}</p> @enderror
                            </div>

                            <div class="min-w-0">
                                <label for="location" class="field-label">Campus location <span class="text-muted font-normal">(optional)</span></label>
                                <input
                                    id="location"
                                    name="location"
                                    type="text"
                                    value="{{ $oldText('location') }}"
                                    maxlength="180"
                                    placeholder="e.g., Abay Dorm Block 3"
                                    class="field-control mt-1.5"
                                    @error('location') aria-invalid="true" aria-describedby="location-error" @enderror
                                >
                                @error('location') <p id="location-error" class="mt-2 text-sm text-[var(--danger-ink)]">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div data-upload-wrapper>
                            <label for="attachments" class="field-label">Photo or video evidence <span class="text-muted font-normal">(optional)</span></label>
                            <input
                                id="attachments"
                                name="attachments[]"
                                type="file"
                                multiple
                                accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime"
                                data-evidence-input
                                data-max-upload-kib="{{ $maxUploadKib }}"
                                class="field-control mt-1.5"
                                aria-describedby="attachments-help @if ($errors->has('attachments') || $errors->has('attachments.*')) attachments-errors @endif"
                                @if ($errors->has('attachments') || $errors->has('attachments.*')) aria-invalid="true" @endif
                            >
                            <p id="attachments-help" class="text-muted mt-2 text-xs leading-relaxed">Up to 3 private files, {{ round($maxUploadKib / 1024) }} MB each. JPG, PNG, WebP, GIF, MP4, WebM, or MOV.</p>
                            <div data-upload-preview class="flex min-w-0 flex-wrap gap-2 [&>*]:max-w-full [&>*]:break-all" aria-live="polite"></div>
                            @if ($errors->has('attachments') || $errors->has('attachments.*'))
                                <ul id="attachments-errors" class="mt-2 text-sm text-[var(--danger-ink)]">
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

                        @unless ($isIndependent)
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-[var(--line)] bg-[var(--surface-subtle)] p-3 transition-colors hover:border-[var(--accent)] focus-within:border-[var(--accent)] sm:p-4">
                                <input
                                    type="checkbox"
                                    name="is_sensitive"
                                    value="1"
                                    @checked(in_array(old('is_sensitive'), [true, 1, '1'], true))
                                    class="mt-0.5 h-4 w-4 shrink-0 rounded border-[var(--line)] text-[var(--accent)] focus:ring-[var(--accent)]"
                                >
                                <span>
                                    <span class="block text-sm font-semibold">Mark as sensitive</span>
                                    <span class="text-muted mt-1 block text-xs leading-relaxed">Only authorized senior Union leads will be able to open this report.</span>
                                </span>
                            </label>
                        @endunless
                    </div>
                </section>

                <fieldset class="panel min-w-0 p-4 sm:p-6">
                    <legend class="sr-only">Privacy preference</legend>
                    <div class="flex items-start gap-3">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-[var(--accent-soft)] text-[var(--accent-ink)]">
                            <x-icon name="lock" class="h-4 w-4" />
                        </span>
                        <div>
                            <h2 class="text-lg font-bold">Privacy preference</h2>
                            <p class="text-muted mt-0.5 text-sm">Stay anonymous or share details so a reviewer can contact you directly.</p>
                        </div>
                    </div>

                    <div class="mt-4 grid gap-2.5 sm:grid-cols-2">
                        @foreach (['anonymous' => ['lock', 'Report anonymously'], 'named' => ['id-card', 'Share my details']] as $mode => [$icon, $label])
                            <label class="min-w-0 cursor-pointer">
                                <input type="radio" name="identity_mode" value="{{ $mode }}" x-model="identityMode" @checked($initialIdentity === $mode) class="peer sr-only" required>
                                <span class="flex min-h-12 items-center gap-2.5 rounded-xl border border-[var(--line)] px-3 py-2 text-sm font-semibold transition-colors hover:border-[var(--accent)] hover:bg-[var(--surface-subtle)] peer-checked:border-[var(--accent)] peer-checked:bg-[var(--accent-soft)] peer-checked:text-[var(--accent-ink)] peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[var(--accent)]">
                                    <x-icon :name="$icon" class="h-4 w-4 shrink-0" />
                                    <span>{{ $label }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>

                    <div x-show="identityMode === 'anonymous'" @if ($initialIdentity !== 'anonymous') x-cloak @endif class="mt-4 rounded-xl bg-[var(--accent-soft)] p-3 text-sm leading-relaxed text-[var(--accent-ink)]">
                        Your personal details stay private. Use your Case Reference and Private Access Code to follow updates and reply.
                    </div>

                    <fieldset
                        x-show="identityMode === 'named'"
                        :disabled="identityMode !== 'named'"
                        @if ($initialIdentity !== 'named') x-cloak @endif
                        class="mt-5 min-w-0 space-y-4 border-t border-[var(--line)] pt-5"
                    >
                        <legend class="sr-only">Reporter details</legend>
                        <div>
                            <label for="reporter_type" class="field-label">Your role at BiT</label>
                            <select id="reporter_type" name="reporter_type" x-model="reporterType" class="field-control mt-1.5 sm:max-w-xs" required>
                                <option value="student" @selected($initialReporterType === 'student')>Student</option>
                                <option value="staff" @selected($initialReporterType === 'staff')>Staff member</option>
                            </select>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="min-w-0">
                                <label for="reporter_name" class="field-label">Full name <span class="text-muted font-normal">(optional)</span></label>
                                <input id="reporter_name" name="reporter_name" type="text" value="{{ $oldText('reporter_name') }}" autocomplete="name" maxlength="120" class="field-control mt-1.5" @error('reporter_name') aria-invalid="true" aria-describedby="reporter-name-error" @enderror>
                                @error('reporter_name') <p id="reporter-name-error" class="mt-2 text-sm text-[var(--danger-ink)]">{{ $message }}</p> @enderror
                            </div>
                            <div class="min-w-0">
                                <label for="reporter_id_number" class="field-label">
                                    <span x-text="reporterType === 'student' ? 'Student ID number' : 'Staff ID number'">{{ $initialReporterType === 'student' ? 'Student ID number' : 'Staff ID number' }}</span>
                                    <span class="text-muted font-normal">(optional)</span>
                                </label>
                                <input
                                    id="reporter_id_number"
                                    name="reporter_id_number"
                                    type="text"
                                    value="{{ $oldText('reporter_id_number') }}"
                                    :maxlength="reporterType === 'student' ? 7 : 40"
                                    :inputmode="reporterType === 'student' ? 'numeric' : 'text'"
                                    :pattern="reporterType === 'student' ? '[0-9]{7}' : null"
                                    class="field-control mt-1.5 font-mono"
                                    aria-describedby="reporter-id-help @error('reporter_id_number') reporter-id-error @enderror"
                                    @error('reporter_id_number') aria-invalid="true" @enderror
                                >
                                <p id="reporter-id-help" x-show="reporterType === 'student'" class="text-muted mt-2 text-xs">Enter exactly 7 digits, without letters or symbols.</p>
                                @error('reporter_id_number') <p id="reporter-id-error" class="mt-2 text-sm text-[var(--danger-ink)]">{{ $message }}</p> @enderror
                            </div>
                            <div class="min-w-0">
                                <label for="reporter_department" class="field-label">Department or faculty <span class="text-muted font-normal">(optional)</span></label>
                                <input id="reporter_department" name="reporter_department" type="text" value="{{ $oldText('reporter_department') }}" maxlength="120" placeholder="e.g., Faculty of Computing" class="field-control mt-1.5" @error('reporter_department') aria-invalid="true" aria-describedby="reporter-department-error" @enderror>
                                @error('reporter_department') <p id="reporter-department-error" class="mt-2 text-sm text-[var(--danger-ink)]">{{ $message }}</p> @enderror
                            </div>
                            <div class="min-w-0">
                                <label for="reporter_contact" class="field-label">Safe contact details <span class="text-muted font-normal">(optional)</span></label>
                                <input id="reporter_contact" name="reporter_contact" type="text" value="{{ $oldText('reporter_contact') }}" maxlength="180" placeholder="Phone, email, or Telegram + safe hours" class="field-control mt-1.5" @error('reporter_contact') aria-invalid="true" aria-describedby="reporter-contact-error" @enderror>
                                @error('reporter_contact') <p id="reporter-contact-error" class="mt-2 text-sm text-[var(--danger-ink)]">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </fieldset>
                </fieldset>

                <div class="flex flex-col-reverse gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                    <a href="{{ route('landing') }}" class="button-secondary">Cancel</a>
                    <button type="submit" class="button-primary" @disabled($categories->isEmpty())>
                        <span>{{ $isIndependent ? 'Submit independent report' : 'Submit report' }}</span>
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-portal-layout>
