<?php

namespace App\Http\Controllers;

use App\Models\CampusCase;
use App\Models\Category;
use App\Models\SiteSetting;
use App\Models\UrgentContact;
use App\Services\TelegramService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UnionCmsController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('manageCms', CampusCase::class);

        $settings = SiteSetting::allSettings();
        $contacts = UrgentContact::orderBy('pathway_type')->orderBy('sort_order')->get();
        $categories = Category::orderBy('sort_order')->orderBy('name')->get();

        return view('union.cms', compact('settings', 'contacts', 'categories'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        Gate::authorize('manageCms', CampusCase::class);

        $section = $request->input('_cms_tab');
        $section = in_array($section, ['copy', 'telegram'], true) ? $section : null;
        $validated = $this->validateCmsForm($request, 'settings', $section, [
            'site_name' => ['required', 'string', 'max:80'],
            'campus_name' => ['required', 'string', 'max:120'],
            'portal_subtitle' => ['required', 'string', 'max:120'],
            'hero_badge' => ['required', 'string', 'max:100'],
            'hero_title' => ['required', 'string', 'max:160'],
            'hero_subtitle' => ['required', 'string', 'max:500'],
            'primary_cta_label' => ['required', 'string', 'max:50'],
            'secondary_cta_label' => ['required', 'string', 'max:50'],
            'urgent_cta_label' => ['required', 'string', 'max:50'],
            'independent_cta_label' => ['required', 'string', 'max:60'],
            'independent_banner_title' => ['required', 'string', 'max:120'],
            'independent_banner_body' => ['required', 'string', 'max:500'],
            'how_step_1_title' => ['required', 'string', 'max:80'],
            'how_step_1_body' => ['required', 'string', 'max:280'],
            'how_step_2_title' => ['required', 'string', 'max:80'],
            'how_step_2_body' => ['required', 'string', 'max:280'],
            'how_step_3_title' => ['required', 'string', 'max:80'],
            'how_step_3_body' => ['required', 'string', 'max:280'],
            'footer_note' => ['required', 'string', 'max:180'],
            'theme_preset' => ['required', Rule::in(['sapphire_gold', 'tana_emerald', 'crimson_obsidian', 'custom'])],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'highlight_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'surface_mode' => ['required', Rule::in(['light_glass', 'deep_glass'])],
            'glass_intensity' => ['required', Rule::in(['subtle', 'balanced', 'bold'])],
            'motion_preset' => ['required', Rule::in(['full', 'gentle', 'minimal'])],
            'enable_webgl_glass' => ['nullable', 'boolean'],
            'telegram_enabled' => ['nullable', 'boolean'],
            'telegram_union_chat_id' => ['nullable', 'string', 'max:64'],
            'telegram_independent_chat_id' => ['nullable', 'string', 'max:64'],
            'logo_upload' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:512'],
            'reset_logo' => ['nullable', 'boolean'],
        ]);

        $payload = collect($validated)
            ->except(['logo_upload', 'reset_logo', 'enable_webgl_glass', 'telegram_enabled'])
            ->all();

        $payload['enable_webgl_glass'] = $request->boolean('enable_webgl_glass') ? '1' : '0';
        $payload['telegram_enabled'] = $request->boolean('telegram_enabled') ? '1' : '0';

        if ($request->boolean('reset_logo')) {
            $payload['logo_data_uri'] = '';
        } elseif ($request->hasFile('logo_upload')) {
            $file = $request->file('logo_upload');
            $mime = $file->getMimeType() ?: 'image/png';
            $payload['logo_data_uri'] = 'data:'.$mime.';base64,'.base64_encode($file->get());
        }

        SiteSetting::setMany($payload, 'cms');

        return $this->redirectToSettings($section)
            ->with('success', 'Portal UI/UX & CMS settings saved.');
    }

    public function testTelegram(TelegramService $telegram): RedirectResponse
    {
        Gate::authorize('manageCms', CampusCase::class);

        $settings = SiteSetting::allSettings();
        $chatId = trim((string) ($settings['telegram_union_chat_id'] ?: config('services.telegram.union_chat_id')));

        $result = $telegram->sendMessage(
            $chatId,
            "🧪 <b>Mela Support BiT Portal Test</b>\n\nTelegram group alerting is connected and operational."
        );

        return $this->redirectToSettings('telegram')
            ->with(
                $result['ok'] ? 'success' : 'error',
                $result['ok']
                    ? 'Test notification sent to the approved Union Telegram chat.'
                    : 'Telegram test failed: '.$result['error'],
            );
    }

    public function storeContact(Request $request): RedirectResponse
    {
        Gate::authorize('manageCms', CampusCase::class);

        $validated = $this->validateCmsForm($request, 'contact-new', 'contacts', [
            'title' => ['required', 'string', 'max:120'],
            'office' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:120'],
            'location' => ['nullable', 'string', 'max:160'],
            'hours' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:400'],
            'pathway_type' => ['required', Rule::in([UrgentContact::PATHWAY_URGENT, UrgentContact::PATHWAY_INDEPENDENT])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        UrgentContact::create(array_merge($validated, [
            'is_active' => true,
            'sort_order' => $validated['sort_order'] ?? 10,
        ]));

        return $this->redirectToSettings('contacts')->with('success', 'Verified BiT contact added.');
    }

    public function updateContact(Request $request, UrgentContact $contact): RedirectResponse
    {
        Gate::authorize('manageCms', CampusCase::class);

        $validated = $this->validateCmsForm($request, 'contact-'.$contact->id, 'contacts', [
            'title' => ['required', 'string', 'max:120'],
            'office' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:120'],
            'location' => ['nullable', 'string', 'max:160'],
            'hours' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:400'],
            'pathway_type' => ['required', Rule::in([UrgentContact::PATHWAY_URGENT, UrgentContact::PATHWAY_INDEPENDENT])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $contact->update(array_merge($validated, [
            'is_active' => $request->boolean('is_active'),
        ]));

        return $this->redirectToSettings('contacts')->with('success', 'Contact updated.');
    }

    public function destroyContact(UrgentContact $contact): RedirectResponse
    {
        Gate::authorize('manageCms', CampusCase::class);

        $contact->delete();

        return $this->redirectToSettings('contacts')->with('success', 'Contact removed.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        Gate::authorize('manageCms', CampusCase::class);

        $validated = $this->validateCmsForm($request, 'category-new', 'categories', [
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:200'],
            'default_sensitive' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $slug = Str::slug($validated['name']);
        if (Category::where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        Category::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'default_sensitive' => $request->boolean('default_sensitive'),
            'sort_order' => $validated['sort_order'] ?? 10,
            'is_active' => true,
        ]);

        return $this->redirectToSettings('categories')->with('success', 'Report category added.');
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        Gate::authorize('manageCms', CampusCase::class);

        $validated = $this->validateCmsForm($request, 'category-'.$category->id, 'categories', [
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:200'],
            'default_sensitive' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'default_sensitive' => $request->boolean('default_sensitive'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return $this->redirectToSettings('categories')->with('success', 'Category updated.');
    }

    private function redirectToSettings(?string $section): RedirectResponse
    {
        return redirect($this->settingsUrl($section));
    }

    private function validateCmsForm(Request $request, string $record, ?string $section, array $rules): array
    {
        $request->merge(['_cms_record' => $record]);

        try {
            return $request->validate($rules);
        } catch (ValidationException $exception) {
            throw $exception->redirectTo($this->settingsUrl($section));
        }
    }

    private function settingsUrl(?string $section): string
    {
        $fragment = $section === null ? '' : '#'.$section;

        return route('union.cms.edit').$fragment;
    }
}
