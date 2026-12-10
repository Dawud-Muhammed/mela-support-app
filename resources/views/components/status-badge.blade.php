@props(['status'])

@php
    $styles = match ($status) {
        'new' => 'bg-sky-100 text-sky-900 border-sky-200',
        'under_review' => 'bg-indigo-100 text-indigo-900 border-indigo-200',
        'sent_to_office' => 'bg-amber-100 text-amber-900 border-amber-200',
        'waiting_for_info' => 'bg-rose-100 text-rose-900 border-rose-200',
        'resolved' => 'bg-emerald-100 text-emerald-900 border-emerald-200',
        default => 'bg-slate-100 text-slate-800 border-slate-200',
    };
    $label = \App\Models\CampusCase::STATUSES[$status] ?? ucfirst(str_replace('_', ' ', (string) $status));
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold tracking-tight {$styles}"]) }}>
    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
    {{ $label }}
</span>
