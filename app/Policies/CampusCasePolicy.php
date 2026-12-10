<?php

namespace App\Policies;

use App\Models\CampusCase;
use App\Models\User;

class CampusCasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isUnionStaff() || $user->isIndependentOversight());
    }

    public function view(User $user, CampusCase $case): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($case->pathway === CampusCase::PATHWAY_INDEPENDENT) {
            return $user->isIndependentOversight();
        }

        if (! $user->isUnionStaff()) {
            return false;
        }

        if ($case->is_sensitive && ! $user->canViewSensitiveCases()) {
            return false;
        }

        return true;
    }

    public function update(User $user, CampusCase $case): bool
    {
        return $this->view($user, $case);
    }

    public function manageCms(User $user): bool
    {
        return $user->is_active && $user->isUnionLead();
    }

    public function manageTeam(User $user): bool
    {
        return $user->is_active && $user->isUnionLead();
    }
}
