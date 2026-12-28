<?php

namespace App\Policies;

use App\Models\PaymentAccount;
use App\Models\User;

class PaymentAccountPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isLandlord();
    }

    public function create(User $user): bool
    {
        return $user->isLandlord();
    }

    public function update(User $user, PaymentAccount $account): bool
    {
        return $user->isLandlord() && $account->user_id === $user->id;
    }

    public function delete(User $user, PaymentAccount $account): bool
    {
        return $this->update($user, $account);
    }
}
