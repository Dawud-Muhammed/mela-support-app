<x-portal-layout title="Get Urgent Help">
    <div class="glass-card rounded-[2rem] p-6 sm:p-10">
        <div class="max-w-3xl">
            <div class="inline-flex items-center gap-2 rounded-full bg-rose-100 px-4 py-1.5 text-xs font-bold uppercase tracking-wider text-rose-800">
                <x-icon name="phone" class="h-4 w-4" />
                <span>Verified BiT Emergency &amp; Support Contacts</span>
            </div>
            <h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">Get urgent help on campus</h1>
            <p class="mt-3 text-base text-adaptive-muted">
                If someone is in immediate danger, needs medical attention, or faces an active safety threat, reach these verified Bahir Dar Institute of Technology desks directly.
            </p>
        </div>

        <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($urgentContacts as $contact)
                <article class="surface-readable rounded-2xl p-6 text-slate-900 flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <span class="rounded-lg bg-rose-50 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-rose-700">
                                {{ $contact->hours ?: 'Campus Desk' }}
                            </span>
                        </div>
                        <h2 class="mt-3 text-lg font-bold">{{ $contact->title }}</h2>
                        <p class="text-xs font-semibold text-slate-500">{{ $contact->office }}</p>
                        @if($contact->description)
                            <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ $contact->description }}</p>
                        @endif
                    </div>

                    <div class="mt-5 space-y-2 border-t border-slate-100 pt-4 text-xs text-slate-600">
                        @if($contact->location)
                            <p><span class="font-bold text-slate-800">Location:</span> {{ $contact->location }}</p>
                        @endif
                        @if($contact->email)
                            <p><span class="font-bold text-slate-800">Email:</span> <a href="mailto:{{ $contact->email }}" class="text-sky-700 hover:underline">{{ $contact->email }}</a></p>
                        @endif
                        @if($contact->phone)
                            <a href="tel:{{ preg_replace('/\s+/', '', $contact->phone) }}" class="mt-2 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-rose-700 transition">
                                <x-icon name="phone" class="h-4 w-4" />
                                <span>Call {{ $contact->phone }}</span>
                            </a>
                        @endif
                    </div>
                </article>
            @empty
                <div class="surface-readable rounded-2xl p-6 text-slate-700 md:col-span-3">
                    No urgent contacts have been configured yet.
                </div>
            @endforelse
        </div>

        <!-- Independent Oversight Contacts -->
        <div class="mt-12 border-t border-slate-200/60 pt-8">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-700">Independent University Oversight</p>
                    <h2 class="mt-1 text-2xl font-extrabold">Complaints about the Students’ Union itself</h2>
                    <p class="mt-1 text-sm text-adaptive-muted">
                        These offices operate independently of the Students’ Union. You can also submit a private digital report routed outside the Union inbox.
                    </p>
                </div>
                <a href="{{ route('report.independent') }}" data-glass-lens class="glass-btn glass-btn-primary px-5 py-3 text-sm">
                    <span>Submit Independent Report</span>
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>

            <div class="mt-6 grid gap-5 md:grid-cols-2">
                @foreach ($independentContacts as $contact)
                    <article class="surface-readable rounded-2xl p-6 text-slate-900">
                        <h3 class="text-lg font-bold">{{ $contact->title }}</h3>
                        <p class="text-xs font-semibold text-amber-800">{{ $contact->office }} @if($contact->hours) · {{ $contact->hours }} @endif</p>
                        @if($contact->description)
                            <p class="mt-2.5 text-sm text-slate-600">{{ $contact->description }}</p>
                        @endif
                        <div class="mt-4 flex flex-wrap gap-3 text-xs text-slate-600">
                            @if($contact->location) <span><strong>Where:</strong> {{ $contact->location }}</span> @endif
                            @if($contact->phone) <span><strong>Phone:</strong> {{ $contact->phone }}</span> @endif
                            @if($contact->email) <span><strong>Email:</strong> {{ $contact->email }}</span> @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </div>
</x-portal-layout>
