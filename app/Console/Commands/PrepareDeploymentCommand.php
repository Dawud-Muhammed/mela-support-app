<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PrepareDeploymentCommand extends Command
{
    protected $signature = 'app:prepare-deployment';

    protected $description = 'Apply migrations and initialize portal data before serving traffic.';

    public function handle(): int
    {
        $connection = DB::connection();

        if ($connection->getDriverName() === 'pgsql') {
            $connection->transaction(function () use ($connection): void {
                // Container instances can start together, including against Neon's transaction pooler.
                $connection->selectOne('select pg_advisory_xact_lock(?, ?)', [1682215831, 1]);
                $this->preparePortal();
            });
        } else {
            $this->preparePortal();
        }

        return self::SUCCESS;
    }

    private function preparePortal(): void
    {
        foreach (['migrate' => ['--force' => true], 'db:seed' => ['--force' => true], 'union:bootstrap-env' => []] as $command => $options) {
            if ($this->call($command, $options) !== self::SUCCESS) {
                throw new RuntimeException("Deployment setup failed while running {$command}.");
            }
        }
    }
}
