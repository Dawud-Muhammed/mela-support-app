<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramService
{
    /**
     * @return array{ok: bool, error: string|null}
     */
    public function sendMessage(?string $chatId, string $message): array
    {
        $botToken = trim((string) config('services.telegram.bot_token'));
        $chatId = trim((string) $chatId);

        if ($botToken === '' || $chatId === '') {
            return [
                'ok' => false,
                'error' => 'Telegram bot token or chat ID is not configured.',
            ];
        }

        $url = "https://api.telegram.org/bot{$botToken}/sendMessage";

        try {
            $response = Http::connectTimeout(5)
                ->timeout(10)
                ->post($url, [
                    'chat_id' => $chatId,
                    'text' => $message,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ]);

            if ($response->successful() && ($response->json('ok') === true || $response->json('ok') === null)) {
                return ['ok' => true, 'error' => null];
            }

            $description = $response->json('description')
                ?? 'HTTP '.$response->status();

            Log::warning('Telegram API returned non-success response.', [
                'status' => $response->status(),
                'description' => $description,
            ]);

            return ['ok' => false, 'error' => (string) $description];
        } catch (Throwable $e) {
            Log::error('Telegram API request failed: '.$e->getMessage());

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }
}
