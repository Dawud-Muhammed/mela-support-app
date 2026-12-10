@props(['class' => 'h-10 w-10'])

@if (!empty($siteSettings['logo_data_uri']))
    <img src="{{ $siteSettings['logo_data_uri'] }}" alt="" {{ $attributes->merge(['class' => $class.' rounded-xl object-contain']) }}>
@else
    <span {{ $attributes->merge(['class' => $class.' brand-mark']) }} aria-hidden="true">
        <svg class="h-[58%] w-[58%]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
            <path d="m9 12 2 2 4-4"/>
        </svg>
    </span>
@endif
