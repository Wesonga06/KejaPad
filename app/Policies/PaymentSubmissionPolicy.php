<?php

namespace App\Policies;

use App\Models\PaymentSubmission;
use App\Models\User;

class PaymentSubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isLandlord();
    }

    public function review(User $user, PaymentSubmission $submission): bool
    {
        return $user->isLandlord() && $submission->tenant->property->user_id === $user->id;
    }
}
