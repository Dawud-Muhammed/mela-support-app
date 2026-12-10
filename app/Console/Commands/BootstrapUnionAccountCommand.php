<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class BootstrapUnionAccountCommand extends Command
{
    protected $signature = 'union:create-account
        {email : Institutional email address}
        {name : Full name of the Union or Oversight member}
        {--role=union_lead : Role (union_lead, union_reviewer, independent_oversight)}
        {--title= : Optional role title}
        {--invite : Generate a one-time invite setup link instead of setting a password now}
        {--password= : Optional password (only for automated provisioning; never uses a default)}';

    protected $description = 'Securely bootstrap an authorized BiT Students’ Union or Oversight account without a default password.';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $name = trim((string) $this->argument('name'));
        $role = (string) $this->option('role');

        if (! in_array($role, [
            User::ROLE_UNION_LEAD,
            User::ROLE_UNION_REVIEWER,
            User::ROLE_INDEPENDENT_OVERSIGHT,
        ], true)) {
            $this->error('Invalid role. Allowed: union_lead, union_reviewer, independent_oversight');

            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error("An account already exists for {$email}.");

            return self::FAILURE;
        }

        $title = $this->option('title') ?: match ($role) {
            User::ROLE_UNION_LEAD => 'Union Lead',
            User::ROLE_INDEPENDENT_OVERSIGHT => 'Independent Oversight Officer',
            default => 'Union Reviewer',
        };

        $useInvite = (bool) $this->option('invite');
        $password = $this->option('password');

        if (! $useInvite && blank($password)) {
            if ($this->input->isInteractive()) {
                $password = $this->secret('Enter a strong password (min 12 chars), or leave empty to generate an invite link');
                if (blank($password)) {
                    $useInvite = true;
                }
            } else {
                $useInvite = true;
            }
        }

        $canViewSensitive = in_array($role, [User::ROLE_UNION_LEAD, User::ROLE_INDEPENDENT_OVERSIGHT], true);

        if ($useInvite) {
            $plainToken = Str::random(48);

            $user = User::create([
                'name' => $name,
                'email' => $email,
                'role' => $role,
                'title' => $title,
                'can_view_sensitive' => $canViewSensitive,
                'is_active' => true,
                'password' => null,
                'invite_token_hash' => hash('sha256', $plainToken),
                'invite_expires_at' => now()->addHours(48),
            ]);

            $inviteUrl = route('union.invite.show', ['token' => $plainToken]);
            $this->info("Created invited {$role} account for {$user->email}.");
            $this->line("One-time setup URL (expires in 48 hours): {$inviteUrl}");

            return self::SUCCESS;
        }

        if (strlen((string) $password) < 10) {
            $this->error('Password must be at least 10 characters.');

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'title' => $title,
            'can_view_sensitive' => $canViewSensitive,
            'is_active' => true,
            'email_verified_at' => now(),
            'activated_at' => now(),
            'password' => Hash::make((string) $password),
        ]);

        $this->info("Created active {$role} account for {$user->email}.");

        return self::SUCCESS;
    }
}
