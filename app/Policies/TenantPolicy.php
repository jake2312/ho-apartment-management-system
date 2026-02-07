<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;

class TenantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isStaff() || $user->isTenant();
    }

    public function view(User $user, Tenant $tenant): bool
    {
        return $user->isAdmin() || $user->isStaff() || $tenant->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Tenant $tenant): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Tenant $tenant): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, Tenant $tenant): bool
    {
        return false;
    }

    public function forceDelete(User $user, Tenant $tenant): bool
    {
        return false;
    }
}
