<?php

namespace App\Console\Commands;

use App\Models\CampusCase;
use App\Services\UnionAlertService;
use Illuminate\Console\Command;

class RetryTelegramAlertsCommand extends Command
{
    protected $signature = 'telegram:retry-alerts';

    protected $description = 'Retry failed or pending Telegram group alerts for submitted campus cases.';

    public function handle(UnionAlertService $alerts): int
    {
        $cases = CampusCase::with('category')
            ->whereIn('telegram_status', [CampusCase::TELEGRAM_FAILED, CampusCase::TELEGRAM_PENDING])
            ->orderBy('id')
            ->get();

        if ($cases->isEmpty()) {
            $this->info('No pending or failed Telegram alerts found.');

            return self::SUCCESS;
        }

        $sent = 0;
        $failed = 0;

        foreach ($cases as $case) {
            if ($alerts->sendNewCaseAlert($case)) {
                $sent++;
            } else {
                $failed++;
            }
        }

        $this->info("Retried {$cases->count()} alert(s): {$sent} sent, {$failed} failed.");

        return self::SUCCESS;
    }
}
