<?php

namespace App\Http\Requests\PaymentSubmission;

use Illuminate\Foundation\Http\FormRequest;

class RejectPaymentSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('review', $this->route('submission'));
    }

    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'rejection_reason.required' => 'Tell the tenant why you are rejecting this payment.',
        ];
    }
}
