@php
    $tabs = [
        'brand' => ['Appearance', 'sliders'],
        'copy' => ['Portal copy', 'book'],
        'contacts' => ['Contacts', 'phone'],
        'categories' => ['Categories', 'inbox'],
        'telegram' => ['Telegram', 'shield'],
    ];
    $brandFields = ['site_name', 'campus_name', 'portal_subtitle', 'theme_preset', 'primary_color', 'accent_color', 'highlight_color', 'surface_mode', 'glass_intensity', 'motion_preset', 'enable_webgl_glass', 'logo_upload', 'reset_logo'];
    $telegramFields = ['telegram_enabled', 'telegram_union_chat_id', 'telegram_independent_chat_id'];
    $recordWithError = old('_cms_record');
    $settingsHaveErrors = $errors->any() && $recordWithError === 'settings';
    $errorTab = match (true) {
        str_starts_with((string) $recordWithError, 'contact-') => 'contacts',
        str_starts_with((string) $recordWithError, 'category-') => 'categories',
        $settingsHaveErrors && $errors->hasAny($brandFields) => 'brand',
        $settingsHaveErrors && $errors->hasAny($telegramFields) => 'telegram',
        $settingsHaveErrors => 'copy',
        default => null,
    };
@endphp
<x-union-layout title="Portal settings">
    <div class="space-y-5" x-data="{
        tab: @js($errorTab ?? 'brand'),
        init() {
            const section = window.location.hash.slice(1)
            if (!@js($errorTab) && ['brand', 'copy', 'contacts', 'categories', 'telegram'].includes(section)) this.tab = section
        },
        open(section) {
            this.tab = section
            window.history.replaceState(null, '', '#' + section)
        },
        keepTab(event) {
            event.target.action = event.target.action.split('#')[0] + '#' + this.tab
        }
    }" @submit="keepTab($event)">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">Portal settings</h1>
                <p class="mt-2 text-sm text-muted">Edit the public portal’s appearance, content, directories, and alerts.</p>
            </div>
            <a href="{{ route('landing') }}" target="_blank" rel="noopener" class="button-secondary shrink-0 self-start sm:self-auto">
                Preview portal <x-icon name="arrow-right" class="h-4 w-4 -rotate-45" />
            </a>
        </header>

        <nav class="panel flex flex-wrap gap-1.5 p-2" aria-label="Portal settings sections">
            @foreach ($tabs as $key => [$label, $icon])
                <button type="button" class="flex min-h-11 items-center gap-2 rounded-lg border border-transparent px-3 py-2 text-sm font-semibold transition-colors hover:bg-[var(--surface-subtle)]" :class="tab === '{{ $key }}' ? 'bg-[var(--accent-soft)] text-[var(--accent-ink)]' : 'text-muted'" :aria-pressed="tab === '{{ $key }}'" aria-controls="{{$key}}-section" @click="open('{{ $key }}')">
                    <x-icon :name="$icon" class="h-4 w-4 shrink-0" />
                    {{ $label }}
                </button>
            @endforeach
        </nav>

        @if($errors->any())
            <div class="notice notice-error" role="alert">
                <x-icon name="shield-alert" class="h-5 w-5 shrink-0" />
                <div>
                    <p class="font-bold">Review the highlighted settings.</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-4">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <form action="{{ route('union.cms.settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4" x-show="['brand', 'copy', 'telegram'].includes(tab)" novalidate>
            @csrf
            @method('PATCH')
            <input type="hidden" name="_cms_record" value="settings">

            <section id="brand-section" class="panel divide-y divide-[var(--line)]" x-show="tab === 'brand'" aria-labelledby="appearance-heading">
                <div class="space-y-4 p-4 sm:p-6">
                    <div>
                        <h2 id="appearance-heading" class="text-lg font-bold tracking-tight">Brand identity</h2>
                        <p class="mt-1 text-sm text-muted">Set the name and logo displayed in the portal header.</p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach (['site_name' => ['Site name', 80], 'campus_name' => ['Campus name', 120], 'portal_subtitle' => ['Portal subtitle', 120]] as $name => [$label, $limit])
                            @includeIsolated('union.cms-field', ['name' => $name, 'label' => $label, 'value' => old($name, $settings[$name]), 'limit' => $limit, 'required' => true, 'showErrors' => $settingsHaveErrors])
                        @endforeach
                    </div>
                    <div class="flex flex-col gap-3 rounded-xl border border-[var(--line)] bg-[var(--surface-subtle)] p-3.5 sm:flex-row sm:items-start sm:gap-4">
                        <x-brand-logo class="h-12 w-12 shrink-0" />
                        <div class="min-w-0 flex-1">
                            <label for="portal-logo" class="field-label mb-1.5">Custom portal logo</label>
                            <input id="portal-logo" type="file" name="logo_upload" accept="image/png,image/jpeg,image/webp" class="field-control" aria-describedby="portal-logo-hint @error('logo_upload') portal-logo-error @enderror" @error('logo_upload') aria-invalid="true" @enderror>
                            <p id="portal-logo-hint" class="mt-1.5 text-xs text-muted">PNG, JPEG, or WebP up to 512 KB.</p>
                            <x-input-error id="portal-logo-error" class="mt-1.5" :messages="$errors->get('logo_upload')" />
                            <label class="mt-1 inline-flex min-h-11 cursor-pointer items-center gap-2 text-sm font-medium">
                                <input type="checkbox" name="reset_logo" value="1" @checked(old('reset_logo'))>
                                Restore default logo
                            </label>
                        </div>
                    </div>
                </div>
                <div class="space-y-4 p-4 sm:p-6">
                    <div>
                        <h3 class="text-base font-bold">Theme and motion</h3>
                        <p class="mt-1 text-sm text-muted">Custom colors apply when Custom palette is selected.</p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        @includeIsolated('union.cms-field', ['name' => 'theme_preset', 'label' => 'Color palette', 'value' => old('theme_preset', $settings['theme_preset']), 'options' => ['sapphire_gold' => 'Mela Indigo', 'tana_emerald' => 'Tana Emerald & Amber', 'crimson_obsidian' => 'Crimson Alert & Gold', 'custom' => 'Custom palette'], 'showErrors' => $settingsHaveErrors])
                        @foreach (['primary_color' => 'Primary color', 'accent_color' => 'Accent color', 'highlight_color' => 'Highlight color'] as $name => $label)
                            @includeIsolated('union.cms-field', ['name' => $name, 'label' => $label, 'value' => old($name, $settings[$name]), 'type' => 'color', 'showErrors' => $settingsHaveErrors])
                        @endforeach
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ([
                            'surface_mode' => ['Appearance', ['light_glass' => 'Light', 'deep_glass' => 'Dark']],
                            'glass_intensity' => ['Accent lighting strength', ['subtle' => 'Subtle', 'balanced' => 'Balanced', 'bold' => 'Bold']],
                            'motion_preset' => ['Motion', ['full' => 'Standard', 'gentle' => 'Gentle', 'minimal' => 'Minimal']],
                        ] as $name => [$label, $options])
                            @includeIsolated('union.cms-field', ['name' => $name, 'label' => $label, 'value' => old($name, $settings[$name]), 'options' => $options, 'showErrors' => $settingsHaveErrors])
                        @endforeach
                    </div>
                    <input type="hidden" name="enable_webgl_glass" value="0">
                    <label class="flex min-h-11 cursor-pointer items-start gap-2.5 rounded-lg border border-[var(--line)] p-3 transition-colors hover:bg-[var(--surface-subtle)]">
                        <input type="checkbox" name="enable_webgl_glass" value="1" @checked(old('enable_webgl_glass', $settings['enable_webgl_glass']) === '1') class="mt-0.5 shrink-0">
                        <span>
                            <span class="block text-sm font-semibold">Ambient accent lighting</span>
                            <span class="block text-xs text-muted">Show decorative color behind the portal’s home page header.</span>
                        </span>
                    </label>
                </div>
            </section>

            <section id="copy-section" class="panel divide-y divide-[var(--line)]" x-show="tab === 'copy'" x-cloak aria-labelledby="copy-heading">
                <div class="space-y-4 p-4 sm:p-6">
                    <h2 id="copy-heading" class="text-lg font-bold tracking-tight">Home page content</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ([
                            ['hero_badge', 'Headline label', 'text', 100, ''], ['footer_note', 'Footer note', 'text', 180, ''],
                            ['hero_title', 'Main headline', 'text', 160, 'sm:col-span-2'], ['hero_subtitle', 'Introduction', 'textarea', 500, 'sm:col-span-2'],
                            ['primary_cta_label', 'Report button label', 'text', 50, ''], ['secondary_cta_label', 'Track button label', 'text', 50, ''],
                            ['urgent_cta_label', 'Urgent help button label', 'text', 50, ''], ['independent_cta_label', 'Independent path button label', 'text', 60, ''],
                        ] as [$name, $label, $type, $limit, $width])
                            @includeIsolated('union.cms-field', ['name' => $name, 'label' => $label, 'value' => old($name, $settings[$name]), 'type' => $type, 'limit' => $limit, 'width' => $width, 'required' => true, 'showErrors' => $settingsHaveErrors])
                        @endforeach
                    </div>
                </div>
                <div class="space-y-4 p-4 sm:p-6">
                    <h3 class="text-base font-bold">How it works</h3>
                    <div class="grid gap-4 xl:grid-cols-3">
                        @for ($step = 1; $step <= 3; $step++)
                            <fieldset class="min-w-0 space-y-3 rounded-xl border border-[var(--line)] p-3.5">
                                <legend class="px-1.5 text-sm font-bold">Step {{ $step }}</legend>
                                @foreach ([['title', 'Title', 'text', 80], ['body', 'Description', 'textarea', 280]] as [$suffix, $label, $type, $limit])
                                    @php($name = "how_step_{$step}_{$suffix}")
                                    @includeIsolated('union.cms-field', ['name' => $name, 'label' => $label, 'value' => old($name, $settings[$name]), 'type' => $type, 'limit' => $limit, 'required' => true, 'showErrors' => $settingsHaveErrors])
                                @endforeach
                            </fieldset>
                        @endfor
                    </div>
                </div>
                <div class="space-y-4 p-4 sm:p-6">
                    <h3 class="text-base font-bold">Independent oversight banner</h3>
                    @includeIsolated('union.cms-field', ['name' => 'independent_banner_title', 'label' => 'Banner title', 'value' => old('independent_banner_title', $settings['independent_banner_title']), 'limit' => 120, 'required' => true, 'showErrors' => $settingsHaveErrors])
                    @includeIsolated('union.cms-field', ['name' => 'independent_banner_body', 'label' => 'Banner message', 'value' => old('independent_banner_body', $settings['independent_banner_body']), 'type' => 'textarea', 'limit' => 500, 'required' => true, 'showErrors' => $settingsHaveErrors])
                </div>
            </section>

            <section id="telegram-section" class="panel space-y-4 p-4 sm:p-6" x-show="tab === 'telegram'" x-cloak aria-labelledby="telegram-heading">
                <div>
                    <h2 id="telegram-heading" class="text-lg font-bold tracking-tight">Telegram alerts</h2>
                    <p class="mt-1 text-sm text-muted">The approved private group receives a generic alert with the case reference and category. Report details remain in Mela Support.</p>
                </div>
                <input type="hidden" name="telegram_enabled" value="0">
                <label class="flex min-h-11 cursor-pointer items-center gap-2.5 rounded-lg border border-[var(--line)] p-3 text-sm font-semibold transition-colors hover:bg-[var(--surface-subtle)]">
                    <input type="checkbox" name="telegram_enabled" value="1" @checked(old('telegram_enabled', $settings['telegram_enabled']) === '1')>
                    Send a generic alert when a routine report arrives
                </label>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach (['telegram_union_chat_id' => 'Approved Union group chat ID', 'telegram_independent_chat_id' => 'Independent Oversight group chat ID (optional)'] as $name => $label)
                        @includeIsolated('union.cms-field', ['name' => $name, 'label' => $label, 'value' => old($name, $settings[$name]), 'limit' => 64, 'showErrors' => $settingsHaveErrors])
                    @endforeach
                </div>
            </section>

            <div class="flex justify-end">
                <button type="submit" class="button-primary w-full sm:w-auto">Save portal settings</button>
            </div>
        </form>

        <section class="panel flex flex-wrap items-center justify-between gap-3 p-4 sm:p-6" x-show="tab === 'telegram'" x-cloak aria-labelledby="telegram-test-heading">
            <div>
                <h3 id="telegram-test-heading" class="text-base font-bold">Test the Telegram connection</h3>
                <p class="mt-1 text-sm text-muted">Send a test notification to the saved Union group.</p>
            </div>
            <form action="{{ route('union.cms.telegram.test') }}" method="POST" class="w-full sm:w-auto">
                @csrf
                <button type="submit" class="button-secondary w-full">Send test notification</button>
            </form>
        </section>

        <section id="contacts-section" class="space-y-5" x-show="tab === 'contacts'" x-cloak aria-labelledby="contacts-heading">
            <div class="panel p-4 sm:p-6">
                <h2 id="contacts-heading" class="text-lg font-bold tracking-tight">Add a campus contact</h2>
                <form action="{{ route('union.cms.contacts.store') }}" method="POST" class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @csrf
                    <input type="hidden" name="_cms_record" value="contact-new">
                    @includeIsolated('union.cms-contact-fields', ['contact' => null, 'formId' => 'contact-new', 'showContactErrors' => $recordWithError === 'contact-new'])
                    <div class="flex justify-end sm:col-span-2 xl:col-span-3">
                        <button type="submit" class="button-primary w-full sm:w-auto">Add contact</button>
                    </div>
                </form>
            </div>

            <div class="panel">
                <h3 class="px-4 py-4 text-lg font-bold tracking-tight sm:px-6">Campus directory</h3>
                @forelse ($contacts as $contact)
                    @php($formId = 'contact-'.$contact->id)
                    <details class="group border-t border-[var(--line)]" @if($recordWithError === $formId) open @endif>
                        <summary class="flex min-h-14 cursor-pointer list-none flex-wrap items-center gap-x-3 gap-y-1 px-4 py-3 marker:hidden transition-colors hover:bg-[var(--surface-subtle)] focus-visible:-outline-offset-2 sm:px-6">
                            <span class="min-w-0 break-words text-sm font-bold">{{ $contact->title }}</span>
                            <span class="min-w-0 break-words text-xs text-muted">{{ $contact->office }}</span>
                            @unless($contact->is_active) <span class="text-xs font-semibold text-muted">Hidden</span> @endunless
                            <x-icon name="arrow-right" class="ml-auto h-4 w-4 shrink-0 text-muted transition-transform group-open:rotate-90" />
                        </summary>
                        <div class="px-4 pb-4 pt-2 sm:px-6 sm:pb-6">
                            <form id="{{ $formId }}-update" action="{{ route('union.cms.contacts.update', $contact) }}" method="POST" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="_cms_record" value="{{ $formId }}">
                                @includeIsolated('union.cms-contact-fields', ['contact' => $contact, 'formId' => $formId, 'showContactErrors' => $recordWithError === $formId])
                                <input type="hidden" name="is_active" value="0">
                                <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 text-sm font-medium sm:col-span-2 xl:col-span-3">
                                    <input type="checkbox" name="is_active" value="1" @checked($recordWithError === $formId ? (bool) old('is_active') : $contact->is_active)>
                                    Visible on portal
                                </label>
                            </form>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <button type="submit" form="{{ $formId }}-update" class="button-primary grow sm:grow-0">Save contact</button>
                                <form action="{{ route('union.cms.contacts.destroy', $contact) }}" method="POST" class="grow sm:grow-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="button-urgent w-full">Delete contact</button>
                                </form>
                            </div>
                        </div>
                    </details>
                @empty
                    <p class="border-t border-[var(--line)] px-4 py-5 text-sm text-muted sm:px-6">No campus contacts have been added.</p>
                @endforelse
            </div>
        </section>

        <section id="categories-section" class="space-y-5" x-show="tab === 'categories'" x-cloak aria-labelledby="categories-heading">
            <div class="panel p-4 sm:p-6">
                <h2 id="categories-heading" class="text-lg font-bold tracking-tight">Add a report category</h2>
                <form action="{{ route('union.cms.categories.store') }}" method="POST" class="mt-4 grid gap-4 sm:grid-cols-2">
                    @csrf
                    <input type="hidden" name="_cms_record" value="category-new">
                    @includeIsolated('union.cms-category-fields', ['category' => null, 'formId' => 'category-new', 'showCategoryErrors' => $recordWithError === 'category-new'])
                    <div class="flex justify-end sm:col-span-2">
                        <button type="submit" class="button-primary w-full sm:w-auto">Add category</button>
                    </div>
                </form>
            </div>

            <div class="panel">
                <h3 class="px-4 py-4 text-lg font-bold tracking-tight sm:px-6">Report categories</h3>
                @forelse ($categories as $category)
                    @php($formId = 'category-'.$category->id)
                    <details class="group border-t border-[var(--line)]" @if($recordWithError === $formId) open @endif>
                        <summary class="flex min-h-14 cursor-pointer list-none flex-wrap items-center gap-x-3 gap-y-1 px-4 py-3 marker:hidden transition-colors hover:bg-[var(--surface-subtle)] focus-visible:-outline-offset-2 sm:px-6">
                            <span class="min-w-0 break-words text-sm font-bold">{{ $category->name }}</span>
                            @if($category->default_sensitive) <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-900">Sensitive</span> @endif
                            @unless($category->is_active) <span class="text-xs font-semibold text-muted">Inactive</span> @endunless
                            <x-icon name="arrow-right" class="ml-auto h-4 w-4 shrink-0 text-muted transition-transform group-open:rotate-90" />
                        </summary>
                        <form action="{{ route('union.cms.categories.update', $category) }}" method="POST" class="grid gap-4 px-4 pb-4 pt-2 sm:grid-cols-2 sm:px-6 sm:pb-6">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="_cms_record" value="{{ $formId }}">
                            @includeIsolated('union.cms-category-fields', ['category' => $category, 'formId' => $formId, 'showCategoryErrors' => $recordWithError === $formId])
                            <div class="flex justify-end sm:col-span-2">
                                <button type="submit" class="button-primary w-full sm:w-auto">Save category</button>
                            </div>
                        </form>
                    </details>
                @empty
                    <p class="border-t border-[var(--line)] px-4 py-5 text-sm text-muted sm:px-6">No report categories have been added.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-union-layout>
