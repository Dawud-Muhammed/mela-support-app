@php
    $fieldId = ($prefix ?? 'settings-').$name;
    $fieldType = $type ?? 'text';
    $hasError = ($showErrors ?? false) && $errors->has($name);
    $value = is_scalar($value) ? $value : '';
@endphp
<div class="min-w-0 {{ $width ?? '' }}">
    <label for="{{ $fieldId }}" class="field-label mb-1.5">{{ $label }}</label>
    @if(isset($options))
        <select id="{{ $fieldId }}" name="{{ $name }}" class="field-control" @if($hasError) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @endif>
            @foreach ($options as $key => $option)
                <option value="{{ $key }}" @selected($value === $key)>{{ $option }}</option>
            @endforeach
        </select>
    @elseif($fieldType === 'textarea')
        <textarea id="{{ $fieldId }}" name="{{ $name }}" rows="3" @required($required ?? false) @if(isset($limit)) maxlength="{{ $limit }}" @endif class="field-control" @if($hasError) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @endif>{{ $value }}</textarea>
    @else
        <input id="{{ $fieldId }}" type="{{ $fieldType }}" name="{{ $name }}" value="{{ $value }}" @required($required ?? false) @if(isset($limit)) maxlength="{{ $limit }}" @endif class="field-control {{ $fieldType === 'color' ? '!p-1.5' : '' }}" @if($hasError) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @endif>
    @endif
    @if($hasError)
        <x-input-error :id="$fieldId.'-error'" class="mt-1.5" :messages="$errors->get($name)" />
    @endif
</div>
