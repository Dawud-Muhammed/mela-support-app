<x-portal-layout title="Track a Report">
    <div class="mx-auto max-w-xl py-4">
        <div class="glass-card rounded-[2rem] p-6 sm:p-10">
            <div class="surface-readable rounded-2xl p-6 sm:p-8 text-slate-900">
                <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-100 text-sky-700">
                    <x-icon name="lock" class="h-6 w-6" />
                </div>
                <h1 class="mt-4 text-2xl font-extrabold tracking-tight sm:text-3xl">Track your report privately</h1>
                <p class="mt-2 text-sm text-slate-600">
                    Enter your Case Reference and the Private Access Code shown when you submitted. No account is required.
                </p>

                <form action="{{ route('track.lookup') }}" method="POST" class="mt-6 space-y-5">
                    @csrf

                    <div>
                        <label for="reference" class="block text-sm font-semibold text-slate-800">Case Reference</label>
                        <input
                            id="reference"
                            name="reference"
                            type="text"
                            required
                            value="{{ old('reference', $prefillReference) }}"
                            placeholder="e.g. BIT-2612-7F3K9A"
                            class="mt-1.5 w-full rounded-xl border-slate-300 bg-white px-4 py-3 font-mono text-sm uppercase text-slate-900 shadow-sm focus:border-sky-500 focus:ring-sky-500"
                        >
                        @error('reference') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="access_code" class="block text-sm font-semibold text-slate-800">Private Access Code</label>
                        <input
                            id="access_code"
                            name="access_code"
                            type="password"
                            required
                            autocomplete="off"
                            placeholder="XXXX-XXXX-XXXX"
                            class="mt-1.5 w-full rounded-xl border-slate-300 bg-white px-4 py-3 font-mono text-sm text-slate-900 shadow-sm focus:border-sky-500 focus:ring-sky-500"
                        >
                        @error('access_code') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" data-glass-lens class="glass-btn glass-btn-primary w-full py-3.5 text-sm">
                        <x-icon name="search" class="h-4 w-4" />
                        <span>View Case Status &amp; Updates</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-portal-layout>
