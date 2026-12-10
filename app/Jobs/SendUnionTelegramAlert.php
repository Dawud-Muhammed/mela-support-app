<?php

namespace App\Jobs;

use App\Models\CampusCase;
use App\Services\UnionAlertService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendUnionTelegramAlert implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(
        public readonly int $campusCaseId,
    ) {}

    public function handle(UnionAlertService $alerts): void
    {
        $case = CampusCase::with('category')->find($this->campusCaseId);
        if (! $case || $case->telegram_status === CampusCase::TELEGRAM_SENT) {
            return;
        }

        $alerts->sendNewCaseAlert($case);
    }
}
