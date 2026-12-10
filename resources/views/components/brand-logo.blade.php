@props(['class' => 'h-10 w-10'])
@php
    $logoDataUri = $siteSettings['logo_data_uri'] ?? '';
@endphp

@if(!empty($logoDataUri))
    <img src="{{ $logoDataUri }}" alt="{{ $siteSettings['site_name'] ?? 'Mela Support' }}" {{ $attributes->merge(['class' => $class.' rounded-xl object-contain']) }}>
@else
    <div {{ $attributes->merge(['class' => $class.' flex items-center justify-center rounded-xl bg-gradient-to-br from-[var(--bit-primary)] to-[var(--bit-accent)] text-white shadow-md ring-1 ring-white/40']) }}>
        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
            <path d="M9 12l2 2 4-4"/>
        </svg>
    </div>
@endif
