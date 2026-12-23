<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UtilityCharge;

class UtilityChargePolicy
{
    public function delete(User $user, UtilityCharge $charge): bool
    {
        return $user->isLandlord() && $charge->property->user_id === $user->id;
    }
}
