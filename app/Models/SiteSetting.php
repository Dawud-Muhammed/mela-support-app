<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SiteSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'group',
    ];

    public static function defaults(): array
    {
        return [
            'site_name' => 'Mela Support',
            'campus_name' => 'Bahir Dar Institute of Technology',
            'portal_subtitle' => 'BiT Students’ Union Casework Portal',
            'hero_badge' => 'No account required · Private case tracking',
            'hero_title' => 'Your voice at BiT, handled with care and clarity.',
            'hero_subtitle' => 'Report campus concerns—from lost IDs and dining issues to academic disagreements—in under a minute. Every report goes straight to the Students’ Union for human review, manual office referral, and confidential follow-up.',
            'primary_cta_label' => 'Report a concern',
            'secondary_cta_label' => 'Track a report',
            'urgent_cta_label' => 'Get urgent help',
            'independent_cta_label' => 'Concern about the Union?',
            'independent_banner_title' => 'Independent BiT Oversight Path',
            'independent_banner_body' => 'If your concern involves the Students’ Union itself or you need external university review, submit directly through the Independent BiT Path. Union members cannot view independent oversight submissions.',
            'how_step_1_title' => 'Submit without an account',
            'how_step_1_body' => 'Share what happened in plain words—anonymously or with your BiT details—and attach optional photo or video evidence.',
            'how_step_2_title' => 'Union review & manual referral',
            'how_step_2_body' => 'A trained Students’ Union reviewer evaluates your case, contacts the right BiT office outside the app, and schedules follow-up.',
            'how_step_3_title' => 'Track privately anytime',
            'how_step_3_body' => 'Use your Case Reference and private Access Code to read official updates, reply, or add evidence without creating a login.',
            'footer_note' => 'Bahir Dar Institute of Technology · Students’ Union Campus Support Portal',
            'theme_preset' => 'sapphire_gold',
            'primary_color' => '#0f296b',
            'accent_color' => '#0ea5e9',
            'highlight_color' => '#f59e0b',
            'surface_mode' => 'light_glass',
            'glass_intensity' => 'balanced',
            'motion_preset' => 'full',
            'enable_webgl_glass' => '1',
            'logo_data_uri' => '',
            'telegram_enabled' => '1',
            'telegram_union_chat_id' => '',
            'telegram_independent_chat_id' => '',
        ];
    }

    public static function allSettings(): array
    {
        $defaults = self::defaults();

        try {
            $stored = Cache::rememberForever('site_settings.all', function () {
                return Schema::hasTable('site_settings')
                    ? self::query()->pluck('value', 'key')->all()
                    : null;
            });

            return array_merge($defaults, array_filter($stored ?? [], fn ($v) => $v !== null));
        } catch (Throwable) {
            return $defaults;
        }
    }

    public static function portalPalette(array $settings): array
    {
        return match ($settings['theme_preset'] ?? 'sapphire_gold') {
            'tana_emerald' => ['#064e3b', '#10b981', '#f59e0b'],
            'crimson_obsidian' => ['#881337', '#f43f5e', '#fbbf24'],
            'custom' => [$settings['primary_color'], $settings['accent_color'], $settings['highlight_color']],
            default => ['#5246cc', '#a09aff', '#76c9f2'],
        };
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $settings = self::allSettings();

        return $settings[$key] ?? $default;
    }

    public static function setMany(array $pairs, string $group = 'general'): void
    {
        foreach ($pairs as $key => $value) {
            self::updateOrCreate(
                ['key' => $key],
                ['value' => $value === null ? '' : (string) $value, 'group' => $group],
            );
        }

        self::clearCache();
    }

    public static function clearCache(): void
    {
        Cache::forget('site_settings.all');
    }
}
