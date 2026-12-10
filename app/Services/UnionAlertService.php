<?php

namespace App\Services;

use App\Models\CampusCase;
use App\Models\SiteSetting;
use Throwable;

class UnionAlertService
{
    public function __construct(
        private readonly TelegramService $telegram,
    ) {}

    public function sendNewCaseAlert(CampusCase $case): bool
    {
        $settings = SiteSetting::allSettings();

        if (($settings['telegram_enabled'] ?? '1') !== '1') {
            $case->forceFill([
                'telegram_status' => CampusCase::TELEGRAM_NOT_APPLICABLE,
                'telegram_last_error' => 'Telegram notifications are disabled in CMS settings.',
            ])->save();

            return false;
        }

        if ($case->pathway === CampusCase::PATHWAY_INDEPENDENT) {
            $independentChatId = trim((string) ($settings['telegram_independent_chat_id'] ?: config('services.telegram.independent_chat_id')));

            if ($independentChatId === '') {
                $case->forceFill([
                    'telegram_status' => CampusCase::TELEGRAM_NOT_APPLICABLE,
                    'telegram_last_error' => null,
                ])->save();

                return false;
            }

            return $this->deliver($case, $independentChatId, $this->buildGenericIndependentMessage($case));
        }

        $unionChatId = trim((string) ($settings['telegram_union_chat_id'] ?: config('services.telegram.union_chat_id')));

        return $this->deliver($case, $unionChatId, $this->buildGenericUnionMessage($case));
    }

    private function deliver(CampusCase $case, string $chatId, string $message): bool
    {
        $attempts = (int) $case->telegram_attempts + 1;

        try {
            $result = $this->telegram->sendMessage($chatId, $message);

            if ($result['ok']) {
                $case->forceFill([
                    'telegram_status' => CampusCase::TELEGRAM_SENT,
                    'telegram_attempts' => $attempts,
                    'telegram_last_error' => null,
                    'telegram_last_attempted_at' => now(),
                    'telegram_sent_at' => now(),
                ])->save();

                return true;
            }

            $case->forceFill([
                'telegram_status' => CampusCase::TELEGRAM_FAILED,
                'telegram_attempts' => $attempts,
                'telegram_last_error' => $result['error'],
                'telegram_last_attempted_at' => now(),
            ])->save();

            return false;
        } catch (Throwable $e) {
            $case->forceFill([
                'telegram_status' => CampusCase::TELEGRAM_FAILED,
                'telegram_attempts' => $attempts,
                'telegram_last_error' => $e->getMessage(),
                'telegram_last_attempted_at' => now(),
            ])->save();

            return false;
        }
    }

    /**
     * Generic alert only: never include report details, identities, locations, attachments, or access codes.
     */
    private function buildGenericUnionMessage(CampusCase $case): string
    {
        $categoryName = e($case->category?->name ?? 'General Concern');
        $reference = e($case->reference);
        $inboxUrl = e(route('union.cases.index'));
        $header = $case->is_sensitive
            ? '🔒 <b>Restricted BiT Campus Case</b>'
            : '📋 <b>New BiT Campus Case</b>';

        return implode("\n", [
            $header,
            '',
            "<b>Reference:</b> <code>{$reference}</code>",
            "<b>Category:</b> {$categoryName}",
            '',
            '<i>Case details, reporter identity, locations, and files remain private inside Mela Support.</i>',
            "Open signed-in Students' Union inbox: {$inboxUrl}",
        ]);
    }

    private function buildGenericIndependentMessage(CampusCase $case): string
    {
        $reference = e($case->reference);
        $inboxUrl = e(route('union.cases.index'));

        return implode("\n", [
            '🛡️ <b>New Independent BiT Oversight Case</b>',
            '',
            "<b>Reference:</b> <code>{$reference}</code>",
            '<i>Open the signed-in Independent Oversight inbox to review.</i>',
            $inboxUrl,
        ]);
    }
}
