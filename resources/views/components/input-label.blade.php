@props(['value' => null])

<label {{ $attributes->class(['field-label block']) }}>
    {{ $value ?? $slot }}
</label>
