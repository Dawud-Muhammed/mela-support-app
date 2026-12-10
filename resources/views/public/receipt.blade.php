<x-portal-layout title="Report Submitted">
    <div
        class="mx-auto max-w-3xl space-y-5"
        x-data="{
            copyStatus: '',
            async copyCredentials() {
                const credentials = [
                    'BiT Mela Support Case',
                    'Case Reference: ' + this.$refs.reference.textContent.trim(),
                    'Private Access Code: ' + this.$refs.accessCode.textContent.trim(),
                ];

                try {
                    await navigator.clipboard.writeText(credentials.join('\n'));
                    this.copyStatus = 'Credentials copied';
                } catch {
                    this.copyStatus = 'Copy is unavailable. Select the reference and code to copy them manually.';
                }
            }
        }"
    >
        <header class="flex items-start gap-3.5 sm:gap-4">
            <div class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-[var(--accent-soft)] text-[var(--accent-ink)] sm:h-12 sm:w-12">
                <x-icon name="check" class="h-5 w-5 sm:h-6 sm:w-6" />
            </div>
            <div class="min-w-0">
                <h1 class="text-2xl font-bold tracking-tight sm:text-4xl">Your report has been received</h1>
                <p class="text-muted mt-2 text-sm leading-relaxed sm:text-base">
                    @if (($receipt['pathway'] ?? 'union') === 'independent')
                        <strong>Independent BiT Oversight</strong> will review your report. Access is restricted to its reviewers.
                    @else
                        Your submission is in the <strong>BiT Students’ Union</strong> inbox for review and referral.
                    @endif
                </p>
            </div>
        </header>

        <section class="panel p-4 sm:p-7" aria-labelledby="save-credentials">
            <div class="flex items-start gap-3">
                <x-icon name="lock" class="mt-0.5 h-5 w-5 shrink-0 text-[var(--accent-ink)]" />
                <div>
                    <h2 id="save-credentials" class="text-lg font-bold">Save your tracking credentials</h2>
                    <p class="text-muted mt-1 text-sm leading-relaxed">You’ll need both to open the tracker. Keep them somewhere private, since lost access codes can’t be recovered.</p>
                </div>
            </div>

            <dl class="mt-5 grid gap-2.5 sm:grid-cols-2">
                <div class="min-w-0 rounded-xl border border-[var(--line)] bg-[var(--surface-subtle)] p-3.5 sm:p-4">
                    <dt class="text-muted text-xs font-semibold">Case Reference</dt>
                    <dd class="mt-1 select-all break-words font-mono text-base font-bold sm:text-lg" x-ref="reference" data-testid="case-reference">{{ $receipt['reference'] }}</dd>
                </div>
                <div class="min-w-0 rounded-xl border border-[var(--line)] bg-[var(--surface-subtle)] p-3.5 sm:p-4">
                    <dt class="text-muted text-xs font-semibold">Private Access Code</dt>
                    <dd class="mt-1 select-all break-words font-mono text-base font-bold sm:text-lg" x-ref="accessCode" data-testid="access-code">{{ $receipt['access_code'] }}</dd>
                </div>
            </dl>

            <div class="no-print mt-4 flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                <button type="button" @click="copyCredentials()" class="button-secondary" x-cloak>Copy reference and code</button>
                <button type="button" onclick="window.print()" class="button-secondary">Print receipt</button>
            </div>
            <p class="no-print mt-2 text-sm font-medium text-[var(--accent-ink)] empty:mt-0" role="status" x-text="copyStatus"></p>

            <div class="mt-5 flex flex-col gap-4 border-t border-[var(--line)] pt-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="text-muted flex min-w-0 flex-wrap gap-x-2 gap-y-1 break-words text-xs">
                    <span class="min-w-0 break-words font-semibold">{{ $receipt['category_name'] }}</span>
                    <span>· {{ $receipt['is_anonymous'] ? 'Anonymous' : 'Details shared' }}</span>
                    <span>· {{ $receipt['submitted_at'] }}</span>
                </div>
                <a href="{{ route('track.form', ['reference' => $receipt['reference']]) }}" class="button-primary no-print shrink-0">
                    <span>Open private tracker</span>
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>
        </section>
    </div>
</x-portal-layout>
