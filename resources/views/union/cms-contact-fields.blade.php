@php
    $contactFields = [
        ['title', 'Contact title', 'text', 120, true, ''],
        ['office', 'BiT office', 'text', 120, true, ''],
        ['pathway_type', 'Directory', 'text', null, true, ''],
        ['phone', 'Phone', 'tel', 50, false, ''],
        ['email', 'Official email', 'email', 120, false, ''],
        ['hours', 'Hours', 'text', 80, false, ''],
        ['location', 'Campus building or room', 'text', 160, false, 'sm:col-span-2 xl:col-span-3'],
        ['description', 'Guidance for students', 'textarea', 400, false, 'sm:col-span-2 xl:col-span-3'],
    ];
    $contactPathways = ['urgent' => 'Urgent Help', 'independent_union_complaint' => 'Independent BiT Path'];
@endphp
@foreach ($contactFields as [$name, $label, $type, $limit, $required, $width])
    @php($contactValue = $contact?->{$name} ?? ($name === 'pathway_type' ? 'urgent' : ''))
    @includeIsolated('union.cms-field', [
        'prefix' => $formId.'-', 'name' => $name, 'label' => $label, 'type' => $type, 'limit' => $limit,
        'required' => $required, 'width' => $width, 'value' => $showContactErrors ? old($name, $contactValue) : $contactValue,
        'options' => $name === 'pathway_type' ? $contactPathways : null, 'showErrors' => $showContactErrors,
    ])
@endforeach
