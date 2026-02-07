<?php

namespace App\Policies;

use App\Models\MaintenanceRequest;
use App\Models\User;

class MaintenanceRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isStaff() || $user->isTenant();
    }

    public function view(User $user, MaintenanceRequest $maintenanceRequest): bool
    {
        return $user->isAdmin()
            || $user->isStaff()
            || $maintenanceRequest->tenant?->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isStaff() || $user->isTenant();
    }

    public function update(User $user, MaintenanceRequest $maintenanceRequest): bool
    {
        if ($user->isAdmin() || $user->isStaff()) {
            return true;
        }

        return $maintenanceRequest->tenant?->user_id === $user->id
            && in_array($maintenanceRequest->status, ['pending', 'in_progress'], true);
    }

    public function delete(User $user, MaintenanceRequest $maintenanceRequest): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, MaintenanceRequest $maintenanceRequest): bool
    {
        return false;
    }

    public function forceDelete(User $user, MaintenanceRequest $maintenanceRequest): bool
    {
        return false;
    }
}
