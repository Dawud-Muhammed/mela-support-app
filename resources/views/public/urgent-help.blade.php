<x-portal-layout title="Get Urgent Help">
    <div class="mx-auto max-w-6xl">
        <header class="max-w-3xl">
            <span class="grid h-11 w-11 place-items-center rounded-xl bg-[var(--danger-soft)] text-[var(--danger-ink)]">
                <x-icon name="phone" class="h-5 w-5" />
            </span>
            <h1 class="mt-4 text-3xl font-bold tracking-tight sm:text-4xl">Get urgent help on campus</h1>
            <p class="text-muted mt-3 text-sm leading-relaxed sm:text-base">
                If someone is in immediate danger or needs medical attention, contact a Bahir Dar Institute of Technology campus desk directly.
            </p>
        </header>

        <section class="mt-6 sm:mt-8" aria-labelledby="urgent-contacts-heading">
            <h2 id="urgent-contacts-heading" class="mb-3 text-lg font-bold">Verified campus contacts</h2>
            <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($urgentContacts as $contact)
                    <article class="panel flex min-w-0 flex-col justify-between p-4 sm:p-5">
                        <div>
                            <h3 class="break-words text-lg font-bold">{{ $contact->title }}</h3>
                            @if ($contact->office)
                                <p class="text-muted mt-1 break-words text-sm">{{ $contact->office }}</p>
                            @endif
                            @if ($contact->hours)
                                <span class="mt-3 inline-flex items-start gap-1.5 rounded-md bg-[var(--danger-soft)] px-2 py-1 text-xs font-semibold text-[var(--danger-ink)]">
                                    <x-icon name="clock" class="h-4 w-4 shrink-0" />
                                    <span class="min-w-0 break-words">{{ $contact->hours }}</span>
                                </span>
                            @endif
                            @if ($contact->description)
                                <p class="text-muted mt-3 break-words text-sm leading-relaxed">{{ $contact->description }}</p>
                            @endif
                        </div>

                        @if ($contact->location || $contact->email || $contact->phone)
                            <div class="mt-4 space-y-3 border-t border-[var(--line)] pt-4">
                                @if ($contact->location)
                                    <p class="break-words text-sm"><span class="text-muted">Location</span> <span class="font-medium">{{ $contact->location }}</span></p>
                                @endif
                                @if ($contact->email)
                                    <a href="mailto:{{ $contact->email }}" class="inline-flex min-h-11 max-w-full items-center break-all text-sm font-semibold text-[var(--accent-ink)] hover:underline">{{ $contact->email }}</a>
                                @endif
                                @if ($contact->phone)
                                    <a href="tel:{{ preg_replace('/\s+/', '', $contact->phone) }}" class="button-danger w-full">
                                        <x-icon name="phone" class="h-4 w-4 shrink-0" />
                                        <span class="min-w-0 break-words">Call {{ $contact->phone }}</span>
                                    </a>
                                @endif
                            </div>
                        @endif
                    </article>
                @empty
                    <p class="panel text-muted p-5 text-sm sm:col-span-2 lg:col-span-3">No urgent contacts have been configured yet.</p>
                @endforelse
            </div>
        </section>

        <section class="mt-8 border-t border-[var(--line)] pt-6 sm:mt-10 sm:pt-8" aria-labelledby="independent-contacts-heading">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 text-sm font-semibold text-[var(--accent-ink)]">
                        <x-icon name="shield" class="h-4 w-4" />
                        <span>Independent BiT Oversight</span>
                    </div>
                    <h2 id="independent-contacts-heading" class="mt-2 text-xl font-bold tracking-tight sm:text-2xl">Complaints about the Students’ Union</h2>
                    <p class="text-muted mt-2 max-w-2xl text-sm leading-relaxed">
                        Contact an oversight office below or submit a private report that goes directly to Independent BiT Oversight.
                    </p>
                </div>
                <a href="{{ route('report.independent') }}" class="button-secondary shrink-0 sm:self-start lg:self-end">
                    <span>Submit independent report</span>
                    <x-icon name="arrow-right" class="h-4 w-4 shrink-0" />
                </a>
            </div>

            @if ($independentContacts->isNotEmpty())
                <div class="mt-5 grid gap-3.5 sm:grid-cols-2">
                    @foreach ($independentContacts as $contact)
                        <article class="panel min-w-0 p-4 sm:p-5">
                            <h3 class="break-words text-lg font-bold">{{ $contact->title }}</h3>
                            @if ($contact->office || $contact->hours)
                                <p class="text-muted mt-1 break-words text-sm">
                                    {{ $contact->office }}@if ($contact->office && $contact->hours) · @endif{{ $contact->hours }}
                                </p>
                            @endif
                            @if ($contact->description)
                                <p class="text-muted mt-3 break-words text-sm leading-relaxed">{{ $contact->description }}</p>
                            @endif
                            @if ($contact->location)
                                <p class="mt-3 break-words text-sm"><span class="text-muted">Location</span> <span class="font-medium">{{ $contact->location }}</span></p>
                            @endif
                            @if ($contact->phone || $contact->email)
                                <div class="mt-4 flex flex-wrap gap-x-4 gap-y-1 border-t border-[var(--line)] pt-1">
                                    @if ($contact->phone)
                                        <a href="tel:{{ preg_replace('/\s+/', '', $contact->phone) }}" class="inline-flex min-h-11 max-w-full items-center gap-1.5 text-sm font-semibold text-[var(--accent-ink)] hover:underline">
                                            <x-icon name="phone" class="h-4 w-4 shrink-0" />
                                            <span class="min-w-0 break-words">{{ $contact->phone }}</span>
                                        </a>
                                    @endif
                                    @if ($contact->email)
                                        <a href="mailto:{{ $contact->email }}" class="inline-flex min-h-11 max-w-full items-center break-all text-sm font-semibold text-[var(--accent-ink)] hover:underline">{{ $contact->email }}</a>
                                    @endif
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-portal-layout>
