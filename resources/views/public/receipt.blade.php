<x-portal-layout title="Report Submitted">
    <div
        class="mx-auto max-w-2xl"
        x-data="{
            copied: false,
            copyCredentials() {
                const text = 'BiT Mela Support Case\\nReference: {{ $receipt['reference'] }}\\nPrivate Access Code: {{ $receipt['access_code'] }}';
                navigator.clipboard?.writeText(text).then(() => {
                    this.copied = true;
                    setTimeout(() => this.copied = false, 2500);
                });
            }
        }"
    >
        <div class="glass-card rounded-[2rem] p-6 sm:p-10">
            <div class="surface-readable rounded-2xl p-6 sm:p-8 text-slate-900">
                <div class="flex items-center gap-3">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
                        <x-icon name="check" class="h-6 w-6" />
                    </div>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-emerald-700">Saved Privately</p>
                        <h1 class="text-2xl font-extrabold">Your report has been received</h1>
                    </div>
                </div>

                <p class="mt-4 text-sm leading-relaxed text-slate-600">
                    @if(($receipt['pathway'] ?? 'union') === 'independent')
                        Your submission has been routed exclusively to <strong>Independent BiT Oversight</strong>. Students’ Union reviewers cannot view it.
                    @else
                        Your submission is now in the <strong>BiT Students’ Union</strong> inbox for human review and manual referral.
                    @endif
                </p>

                <!-- Private Credentials Box -->
                <div class="mt-6 rounded-2xl border-2 border-sky-200 bg-sky-50/70 p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-sky-900">Save These Credentials Now</p>
                    <p class="mt-1 text-xs text-sky-800">
                        For your privacy, your Private Access Code is stored only as a cryptographic hash and cannot be recovered if lost.
                    </p>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div class="rounded-xl border border-sky-200 bg-white p-3.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Case Reference</p>
                            <p class="mt-1 font-mono text-lg font-extrabold tracking-wide text-slate-900" data-testid="case-reference">{{ $receipt['reference'] }}</p>
                        </div>
                        <div class="rounded-xl border border-sky-200 bg-white p-3.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Private Access Code</p>
                            <p class="mt-1 font-mono text-lg font-extrabold tracking-wide text-slate-900" data-testid="access-code">{{ $receipt['access_code'] }}</p>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2.5 no-print">
                        <button type="button" @click="copyCredentials()" class="glass-btn glass-btn-tinted px-4 py-2 text-xs font-bold">
                            <span x-text="copied ? 'Copied to clipboard!' : 'Copy Reference & Access Code'"></span>
                        </button>
                        <button type="button" onclick="window.print()" class="glass-btn glass-btn-tinted px-4 py-2 text-xs font-bold">
                            Print Receipt
                        </button>
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-5 text-xs text-slate-500">
                    <div>
                        <span class="font-semibold text-slate-700">{{ $receipt['category_name'] }}</span> ·
                        <span>{{ $receipt['is_anonymous'] ? 'Anonymous' : 'Details shared' }}</span> ·
                        <span>{{ $receipt['submitted_at'] }}</span>
                    </div>
                    <a href="{{ route('track.form', ['reference' => $receipt['reference']]) }}" data-glass-lens class="glass-btn glass-btn-primary px-5 py-2.5 text-sm no-print">
                        <x-icon name="lock" class="h-4 w-4" />
                        <span>Open Private Tracker</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-portal-layout>
