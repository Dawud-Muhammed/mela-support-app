<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class BootstrapFromEnvCommand extends Command
{
    protected $signature = 'union:bootstrap-env';

    protected $description = 'Idempotently create initial Union Lead and Independent Oversight accounts from environment variables when present.';

    public function handle(): int
    {
        $this->provisionIfConfigured(
            email: config('portal.bootstrap.union_email'),
            name: config('portal.bootstrap.union_name', 'BiT Union Lead'),
            password: config('portal.bootstrap.union_password'),
            role: User::ROLE_UNION_LEAD,
            title: 'Union Lead',
        );

        $this->provisionIfConfigured(
            email: config('portal.bootstrap.oversight_email'),
            name: config('portal.bootstrap.oversight_name', 'BiT Independent Oversight'),
            password: config('portal.bootstrap.oversight_password'),
            role: User::ROLE_INDEPENDENT_OVERSIGHT,
            title: 'Independent Oversight Officer',
        );

        return self::SUCCESS;
    }

    private function provisionIfConfigured(
        ?string $email,
        ?string $name,
        ?string $password,
        string $role,
        string $title,
    ): void {
        $email = strtolower(trim((string) $email));
        $password = (string) $password;

        if ($email === '' || $password === '') {
            return;
        }

        if (strlen($password) < 10) {
            $this->warn("Skipping {$role} bootstrap for {$email}: password must be at least 10 characters.");

            return;
        }

        if (User::where('email', $email)->exists()) {
            return;
        }

        User::create([
            'name' => trim((string) $name) ?: $title,
            'email' => $email,
            'role' => $role,
            'title' => $title,
            'can_view_sensitive' => true,
            'is_active' => true,
            'email_verified_at' => now(),
            'activated_at' => now(),
            'password' => Hash::make($password),
        ]);

        $this->info("Bootstrapped {$role} account for {$email}.");
    }
}
