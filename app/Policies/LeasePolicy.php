<?php

namespace App\Policies;

use App\Models\Lease;
use App\Models\User;

class LeasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isStaff() || $user->isTenant();
    }

    public function view(User $user, Lease $lease): bool
    {
        return $user->isAdmin() || $user->isStaff() || $lease->tenant?->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Lease $lease): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Lease $lease): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, Lease $lease): bool
    {
        return false;
    }

    public function forceDelete(User $user, Lease $lease): bool
    {
        return false;
    }
}
