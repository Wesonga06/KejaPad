<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;
use App\Models\Utility;

class UtilityPolicy
{
    public function manage(User $user, Property $property): bool
    {
        return $user->isLandlord() && $property->user_id === $user->id;
    }

    public function record(User $user, Property $property): bool
    {
        return $this->manage($user, $property)
            || ($user->isCaretaker() && $property->caretakers()->whereKey($user->id)->exists());
    }

    public function update(User $user, Utility $utility): bool
    {
        return $this->manage($user, $utility->property);
    }

    public function delete(User $user, Utility $utility): bool
    {
        return $this->manage($user, $utility->property);
    }
}
