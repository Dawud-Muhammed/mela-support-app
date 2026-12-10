<x-union-layout title="Portal CMS & UI/UX" subtitle="Branding, Liquid Glass theme, contacts, categories, and Telegram">
    <div class="space-y-6" x-data="{ tab: 'brand' }">
        <!-- CMS Header -->
        <div class="glass-card rounded-[2rem] p-6 sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <a href="{{ route('union.cases.index') }}" class="text-xs font-bold uppercase tracking-wider text-sky-700 hover:underline">← Back to Union Inbox</a>
                    <h1 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">Portal CMS &amp; UI/UX Studio</h1>
                    <p class="mt-1 text-sm text-adaptive-muted">
                        Adjust branding, logo, Liquid Glass theme &amp; motion, hero copy, urgent BiT contacts, categories, and Telegram alerts.
                    </p>
                </div>
                <a href="{{ route('landing') }}" target="_blank" class="glass-btn glass-btn-tinted px-4 py-2.5 text-xs sm:text-sm">
                    Preview Homepage →
                </a>
            </div>

            <div class="mt-5 overflow-x-auto pb-1">
                <div class="glass-tabs" data-glass-tabs>
                    <div class="glass-tab-indicator" aria-hidden="true"></div>
                    <button type="button" class="glass-tab" :data-active="tab === 'brand' ? 'true' : 'false'" @click="tab = 'brand'">Brand, Theme &amp; Motion</button>
                    <button type="button" class="glass-tab" :data-active="tab === 'copy' ? 'true' : 'false'" @click="tab = 'copy'">Hero &amp; Site Copy</button>
                    <button type="button" class="glass-tab" :data-active="tab === 'contacts' ? 'true' : 'false'" @click="tab = 'contacts'">Urgent &amp; Independent Contacts</button>
                    <button type="button" class="glass-tab" :data-active="tab === 'categories' ? 'true' : 'false'" @click="tab = 'categories'">Categories</button>
                    <button type="button" class="glass-tab" :data-active="tab === 'telegram' ? 'true' : 'false'" @click="tab = 'telegram'">Telegram Alerts</button>
                </div>
            </div>
        </div>

        <!-- Settings Form (Brand, Copy, Telegram) -->
        <form action="{{ route('union.cms.settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6" x-show="tab === 'brand' || tab === 'copy' || tab === 'telegram'">
            @csrf
            @method('PATCH')

            <!-- Tab: Brand, Theme & Motion -->
            <section class="glass-card rounded-[2rem] p-6 sm:p-8" x-show="tab === 'brand'">
                <div class="surface-readable rounded-2xl p-6 text-slate-900 space-y-6">
                    <h2 class="text-lg font-bold">Brand Identity, Logo &amp; Liquid Glass UI</h2>

                    <div class="grid gap-5 md:grid-cols-3">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Site Name</label>
                            <input type="text" name="site_name" value="{{ old('site_name', $settings['site_name']) }}" required class="mt-1.5 w-full rounded-xl border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Campus Name</label>
                            <input type="text" name="campus_name" value="{{ old('campus_name', $settings['campus_name']) }}" required class="mt-1.5 w-full rounded-xl border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Portal Subtitle</label>
                            <input type="text" name="portal_subtitle" value="{{ old('portal_subtitle', $settings['portal_subtitle']) }}" required class="mt-1.5 w-full rounded-xl border-slate-300 text-sm">
                        </div>
                    </div>

                    <!-- Logo Upload -->
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 flex flex-wrap items-center gap-5">
                        <x-brand-logo class="h-14 w-14" />
                        <div class="flex-1 min-w-[200px]">
                            <label class="block text-sm font-bold text-slate-800">Custom Portal Logo (PNG, JPG, WebP up to 512 KB)</label>
                            <input type="file" name="logo_upload" accept="image/png,image/jpeg,image/webp" class="mt-1.5 block text-xs text-slate-600">
                            <label class="mt-2 inline-flex items-center gap-2 text-xs text-slate-600">
                                <input type="checkbox" name="reset_logo" value="1" class="rounded border-slate-300">
                                <span>Reset to default BiT shield emblem</span>
                            </label>
                        </div>
                    </div>

                    <!-- Theme & Colors -->
                    <div class="grid gap-5 md:grid-cols-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Theme Preset</label>
                            <select name="theme_preset" class="mt-1.5 w-full rounded-xl border-slate-300 text-sm">
                                <option value="sapphire_gold" @selected($settings['theme_preset'] === 'sapphire_gold')>BiT Sapphire &amp; Gold</option>
                                <option value="tana_emerald" @selected($settings['theme_preset'] === 'tana_emerald')>Tana Emerald &amp; Amber</option>
                                <option value="crimson_obsidian" @selected($settings['theme_preset'] === 'crimson_obsidian')>Crimson Alert &amp; Gold</option>
                                <option value="custom" @selected($settings['theme_preset'] === 'custom')>Custom Hex Palette</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Primary Color</label>
                            <input type="color" name="primary_color" value="{{ old('primary_color', $settings['primary_color']) }}" class="mt-1.5 h-10 w-full rounded-xl border-slate-300 p-1">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Accent Color</label>
                            <input type="color" name="accent_color" value="{{ old('accent_color', $settings['accent_color']) }}" class="mt-1.5 h-10 w-full rounded-xl border-slate-300 p-1">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Highlight Color</label>
                            <input type="color" name="highlight_color" value="{{ old('highlight_color', $settings['highlight_color']) }}" class="mt-1.5 h-10 w-full rounded-xl border-slate-300 p-1">
                        </div>
                    </div>

                    <div class="grid gap-5 md:grid-cols-3">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Surface Mode</label>
                            <select name="surface_mode" class="mt-1.5 w-full rounded-xl border-slate-300 text-sm">
                                <option value="light_glass" @selected($settings['surface_mode'] === 'light_glass')>Daylight Frosted Glass</option>
                                <option value="deep_glass" @selected($settings['surface_mode'] === 'deep_glass')>Midnight Deep Glass</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Glass Refraction Intensity</label>
                            <select name="glass_intensity" class="mt-1.5 w-full rounded-xl border-slate-300 text-sm">
                                <option value="subtle" @selected($settings['glass_intensity'] === 'subtle')>Subtle (High Opacity)</option>
                                <option value="balanced" @selected($settings['glass_intensity'] === 'balanced')>Balanced</option>
                                <option value="bold" @selected($settings['glass_intensity'] === 'bold')>Bold Translucent</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Motion Preset</label>
                            <select name="motion_preset" class="mt-1.5 w-full rounded-xl border-slate-300 text-sm">
                                <option value="full" @selected($settings['motion_preset'] === 'full')>Full Spring &amp; WebGL</option>
                                <option value="gentle" @selected($settings['motion_preset'] === 'gentle')>Gentle</option>
                                <option value="minimal" @selected($settings['motion_preset'] === 'minimal')>Minimal / Reduced</option>
                            </select>
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-slate-800">
                        <input type="checkbox" name="enable_webgl_glass" value="1" @checked(($settings['enable_webgl_glass'] ?? '1') === '1') class="rounded border-slate-300">
                        <span>Enable WebGL2 optical glass lens shader (automatically falls back when unsupported)</span>
                    </label>
                </div>
            </section>

            <!-- Tab: Hero & Copy -->
            <section class="glass-card rounded-[2rem] p-6 sm:p-8" x-show="tab === 'copy'" x-cloak>
                <div class="surface-readable rounded-2xl p-6 text-slate-900 space-y-5">
                    <h2 class="text-lg font-bold">Homepage Hero, Workflow Steps &amp; Independent Path Copy</h2>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Hero Badge</label>
                            <input type="text" name="hero_badge" value="{{ old('hero_badge', $settings['hero_badge']) }}" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Footer Note</label>
                            <input type="text" name="footer_note" value="{{ old('footer_note', $settings['footer_note']) }}" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Hero Headline</label>
                        <input type="text" name="hero_title" value="{{ old('hero_title', $settings['hero_title']) }}" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Hero Subheadline</label>
                        <textarea name="hero_subtitle" rows="3" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">{{ old('hero_subtitle', $settings['hero_subtitle']) }}</textarea>
                    </div>

                    <div class="grid gap-4 md:grid-cols-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600">Primary CTA</label>
                            <input type="text" name="primary_cta_label" value="{{ old('primary_cta_label', $settings['primary_cta_label']) }}" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600">Secondary CTA</label>
                            <input type="text" name="secondary_cta_label" value="{{ old('secondary_cta_label', $settings['secondary_cta_label']) }}" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600">Urgent Help CTA</label>
                            <input type="text" name="urgent_cta_label" value="{{ old('urgent_cta_label', $settings['urgent_cta_label']) }}" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600">Independent Path CTA</label>
                            <input type="text" name="independent_cta_label" value="{{ old('independent_cta_label', $settings['independent_cta_label']) }}" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-3">
                        @for($i = 1; $i <= 3; $i++)
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 space-y-2">
                                <label class="block text-xs font-bold text-slate-600">Step {{ $i }} Title</label>
                                <input type="text" name="how_step_{{ $i }}_title" value="{{ old("how_step_{$i}_title", $settings["how_step_{$i}_title"]) }}" required class="w-full rounded-lg border-slate-300 text-xs">
                                <label class="block text-xs font-bold text-slate-600">Step {{ $i }} Description</label>
                                <textarea name="how_step_{{ $i }}_body" rows="3" required class="w-full rounded-lg border-slate-300 text-xs">{{ old("how_step_{$i}_body", $settings["how_step_{$i}_body"]) }}</textarea>
                            </div>
                        @endfor
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-600">Independent Oversight Banner Title</label>
                            <input type="text" name="independent_banner_title" value="{{ old('independent_banner_title', $settings['independent_banner_title']) }}" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600">Independent Oversight Banner Body</label>
                            <textarea name="independent_banner_body" rows="2" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">{{ old('independent_banner_body', $settings['independent_banner_body']) }}</textarea>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Tab: Telegram Alerts -->
            <section class="glass-card rounded-[2rem] p-6 sm:p-8" x-show="tab === 'telegram'" x-cloak>
                <div class="surface-readable rounded-2xl p-6 text-slate-900 space-y-5">
                    <h2 class="text-lg font-bold">Generic Telegram Group Alerting</h2>
                    <p class="text-xs text-slate-600">
                        Only generic case references and categories are sent to the approved private group. Report text, identities, locations, attachments, and access codes always remain inside Mela Support.
                    </p>

                    <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-slate-800">
                        <input type="checkbox" name="telegram_enabled" value="1" @checked(($settings['telegram_enabled'] ?? '1') === '1') class="rounded border-slate-300">
                        <span>Send generic Telegram alert when a new routine report arrives</span>
                    </label>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Approved Union Group Chat ID</label>
                            <input type="text" name="telegram_union_chat_id" value="{{ old('telegram_union_chat_id', $settings['telegram_union_chat_id']) }}" placeholder="Defaults to TELEGRAM_UNION_CHAT_ID env" class="mt-1.5 w-full rounded-xl border-slate-300 font-mono text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Independent Oversight Chat ID (Optional)</label>
                            <input type="text" name="telegram_independent_chat_id" value="{{ old('telegram_independent_chat_id', $settings['telegram_independent_chat_id']) }}" placeholder="Optional separate oversight chat" class="mt-1.5 w-full rounded-xl border-slate-300 font-mono text-sm">
                        </div>
                    </div>
                </div>
            </section>

            <div class="flex justify-end">
                <button type="submit" data-glass-lens class="glass-btn glass-btn-primary px-7 py-3 text-sm">Save All UI/UX &amp; CMS Settings</button>
            </div>
        </form>

        <!-- Separate Telegram Test Form -->
        <div class="glass-card rounded-[2rem] p-6" x-show="tab === 'telegram'" x-cloak>
            <div class="surface-readable rounded-2xl p-5 text-slate-900 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-sm font-bold">Verify Telegram Bot Connection</p>
                    <p class="text-xs text-slate-500">Sends a test ping using `TELEGRAM_BOT_TOKEN` to the configured Union group chat ID.</p>
                </div>
                <form action="{{ route('union.cms.telegram.test') }}" method="POST">
                    @csrf
                    <button type="submit" class="glass-btn glass-btn-tinted px-4 py-2 text-xs font-bold">Send Test Telegram Ping</button>
                </form>
            </div>
        </div>

        <!-- Tab: Urgent & Independent Contacts -->
        <section class="glass-card rounded-[2rem] p-6 sm:p-8 space-y-6" x-show="tab === 'contacts'" x-cloak>
            <div class="surface-readable rounded-2xl p-6 text-slate-900">
                <h2 class="text-lg font-bold">Add Verified BiT Contact</h2>
                <form action="{{ route('union.cms.contacts.store') }}" method="POST" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @csrf
                    <input type="text" name="title" placeholder="Contact Title *" required class="rounded-xl border-slate-300 text-sm">
                    <input type="text" name="office" placeholder="BiT Office Name *" required class="rounded-xl border-slate-300 text-sm">
                    <select name="pathway_type" class="rounded-xl border-slate-300 text-sm">
                        <option value="urgent">Urgent Help Directory</option>
                        <option value="independent_union_complaint">Independent BiT Path (Union Complaints)</option>
                    </select>
                    <input type="text" name="phone" placeholder="Phone number" class="rounded-xl border-slate-300 text-sm">
                    <input type="email" name="email" placeholder="Official email" class="rounded-xl border-slate-300 text-sm">
                    <input type="text" name="hours" placeholder="Hours (e.g. 24/7)" class="rounded-xl border-slate-300 text-sm">
                    <input type="text" name="location" placeholder="Campus building / room" class="rounded-xl border-slate-300 text-sm sm:col-span-2">
                    <button type="submit" class="glass-btn glass-btn-primary py-2.5 text-sm">Add Contact</button>
                    <textarea name="description" rows="2" placeholder="Brief guidance for students..." class="rounded-xl border-slate-300 text-sm sm:col-span-3"></textarea>
                </form>
            </div>

            <div class="space-y-3">
                @foreach ($contacts as $contact)
                    <div class="surface-readable rounded-2xl p-5 text-slate-900">
                        <form action="{{ route('union.cms.contacts.update', $contact) }}" method="POST" class="grid gap-3 sm:grid-cols-3">
                            @csrf
                            @method('PATCH')
                            <input type="text" name="title" value="{{ $contact->title }}" required class="rounded-xl border-slate-300 text-sm font-semibold">
                            <input type="text" name="office" value="{{ $contact->office }}" required class="rounded-xl border-slate-300 text-sm">
                            <select name="pathway_type" class="rounded-xl border-slate-300 text-sm">
                                <option value="urgent" @selected($contact->pathway_type === 'urgent')>Urgent Help</option>
                                <option value="independent_union_complaint" @selected($contact->pathway_type === 'independent_union_complaint')>Independent BiT Path</option>
                            </select>
                            <input type="text" name="phone" value="{{ $contact->phone }}" placeholder="Phone" class="rounded-xl border-slate-300 text-sm">
                            <input type="text" name="location" value="{{ $contact->location }}" placeholder="Location" class="rounded-xl border-slate-300 text-sm">
                            <input type="text" name="hours" value="{{ $contact->hours }}" placeholder="Hours" class="rounded-xl border-slate-300 text-sm">
                            <div class="sm:col-span-3 flex flex-wrap items-center justify-between gap-3 pt-1">
                                <label class="inline-flex items-center gap-2 text-xs font-semibold">
                                    <input type="checkbox" name="is_active" value="1" @checked($contact->is_active) class="rounded border-slate-300">
                                    <span>Visible on portal</span>
                                </label>
                                <div class="flex gap-2">
                                    <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white">Save</button>
                                </div>
                            </div>
                        </form>
                        <form action="{{ route('union.cms.contacts.destroy', $contact) }}" method="POST" class="mt-2 text-right">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-bold text-rose-600 hover:underline">Delete contact</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- Tab: Categories -->
        <section class="glass-card rounded-[2rem] p-6 sm:p-8 space-y-6" x-show="tab === 'categories'" x-cloak>
            <div class="surface-readable rounded-2xl p-6 text-slate-900">
                <h2 class="text-lg font-bold">Add Report Category</h2>
                <form action="{{ route('union.cms.categories.store') }}" method="POST" class="mt-4 grid gap-3 sm:grid-cols-3">
                    @csrf
                    <input type="text" name="name" placeholder="Category name *" required class="rounded-xl border-slate-300 text-sm">
                    <input type="text" name="description" placeholder="Short description" class="rounded-xl border-slate-300 text-sm sm:col-span-2">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold">
                        <input type="checkbox" name="default_sensitive" value="1" class="rounded border-slate-300">
                        <span>Restricted / sensitive by default</span>
                    </label>
                    <button type="submit" class="glass-btn glass-btn-primary py-2.5 text-sm sm:col-start-3">Add Category</button>
                </form>
            </div>

            <div class="space-y-3">
                @foreach ($categories as $category)
                    <form action="{{ route('union.cms.categories.update', $category) }}" method="POST" class="surface-readable rounded-2xl p-4 text-slate-900 grid gap-3 sm:grid-cols-[1fr_1.5fr_auto]">
                        @csrf
                        @method('PATCH')
                        <input type="text" name="name" value="{{ $category->name }}" required class="rounded-xl border-slate-300 text-sm font-semibold">
                        <input type="text" name="description" value="{{ $category->description }}" class="rounded-xl border-slate-300 text-sm">
                        <div class="flex flex-wrap items-center gap-3">
                            <label class="inline-flex items-center gap-1.5 text-xs font-semibold">
                                <input type="checkbox" name="default_sensitive" value="1" @checked($category->default_sensitive) class="rounded border-slate-300">
                                <span>Sensitive</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 text-xs font-semibold">
                                <input type="checkbox" name="is_active" value="1" @checked($category->is_active) class="rounded border-slate-300">
                                <span>Active</span>
                            </label>
                            <button type="submit" class="rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-bold text-white">Save</button>
                        </div>
                    </form>
                @endforeach
            </div>
        </section>
    </div>
</x-union-layout>
