<x-portal-layout title="Track a Report">
    @php($reference = old('reference', $prefillReference))
    <div class="mx-auto grid max-w-4xl items-start gap-6 py-2 sm:py-6 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)] lg:gap-10">
        <div class="min-w-0 lg:pt-6">
            <span class="grid h-11 w-11 place-items-center rounded-xl bg-[var(--accent-soft)] text-[var(--accent-ink)]">
                <x-icon name="lock" class="h-5 w-5" />
            </span>
            <h1 class="mt-4 text-3xl font-bold tracking-tight sm:text-4xl">Track your report privately</h1>
            <p class="text-muted mt-3 max-w-md text-sm leading-relaxed sm:text-base">
                Use the Case Reference and Private Access Code from your receipt to view the status, read updates, or send a follow-up.
            </p>
            <a href="{{ route('report.create') }}" class="mt-4 inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-[var(--accent-ink)] hover:underline">
                Submit a new report
                <x-icon name="arrow-right" class="h-3.5 w-3.5 shrink-0" />
            </a>
        </div>

        <form action="{{ route('track.lookup') }}" method="POST" class="panel min-w-0 space-y-5 p-4 sm:p-7">
            @csrf

            <div>
                <label for="reference" class="field-label">Case Reference</label>
                <input
                    id="reference"
                    name="reference"
                    type="text"
                    required
                    maxlength="32"
                    autocapitalize="characters"
                    autocomplete="off"
                    spellcheck="false"
                    value="{{ is_string($reference) ? $reference : $prefillReference }}"
                    placeholder="e.g., BIT-2612-7F3K9A"
                    class="field-control mt-1.5 font-mono"
                    @error('reference') aria-invalid="true" aria-describedby="reference-error" @enderror
                >
                @error('reference') <p id="reference-error" class="mt-2 text-sm text-[var(--danger-ink)]">{{ $message }}</p> @enderror
            </div>

            <div x-data="{visible: false}">
                <label for="access_code" class="field-label">Private Access Code</label>
                <div class="relative mt-1.5">
                    <input
                        id="access_code"
                        name="access_code"
                        type="password"
                        :type="visible ? 'text' : 'password'"
                        required
                        maxlength="32"
                        autocomplete="off"
                        autocapitalize="characters"
                        spellcheck="false"
                        placeholder="XXXX-XXXX-XXXX"
                        class="field-control font-mono !pr-20"
                        @error('access_code') aria-invalid="true" aria-describedby="access-error" @enderror
                    >
                    <button
                        type="button"
                        x-cloak
                        @click="visible = !visible"
                        :aria-label="visible ? 'Hide access code' : 'Show access code'"
                        aria-controls="access_code"
                        class="absolute inset-y-0 right-0 flex min-w-16 items-center justify-center rounded-r-xl px-3 text-sm font-semibold text-[var(--accent-ink)] transition-colors hover:bg-[var(--accent-soft)]"
                        x-text="visible ? 'Hide' : 'Show'"
                    >Show</button>
                </div>
                @error('access_code') <p id="access-error" class="mt-2 text-sm text-[var(--danger-ink)]">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="button-primary w-full">
                <x-icon name="search" class="h-4 w-4" />
                <span>View case updates</span>
            </button>
        </form>
    </div>
</x-portal-layout>
