<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;

class PropertyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isLandlord();
    }

    public function view(User $user, Property $property): bool
    {
        return $property->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isLandlord();
    }

    public function update(User $user, Property $property): bool
    {
        return $property->user_id === $user->id;
    }

    public function delete(User $user, Property $property): bool
    {
        return $property->user_id === $user->id;
    }

    public function restore(User $user, Property $property): bool
    {
        return $property->user_id === $user->id;
    }

    // Detach a caretaker from this property (revoking access while keeping history).
    public function revokeAccess(User $user, Property $property): bool
    {
        return $user->isLandlord() && $property->user_id === $user->id;
    }
}
