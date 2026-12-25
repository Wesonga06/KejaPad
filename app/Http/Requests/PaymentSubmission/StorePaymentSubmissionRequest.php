<?php

namespace App\Http\Requests\PaymentSubmission;

use App\Models\PaymentAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentSubmissionRequest extends FormRequest
{
    private ?PaymentAccount $selectedAccount = null;

    public function authorize(): bool
    {
        return $this->user()->can('pay', $this->route('rent'));
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->reference)) {
            $this->merge(['reference' => strtoupper(preg_replace('/\s+/', '', $this->reference))]);
        }
    }

    public function rules(): array
    {
        $isMpesa = $this->account()?->method() === 'mpesa';

        return [
            'payment_account_id' => ['required', 'integer', function ($attribute, $value, $fail) {
                if (! $this->account()) {
                    $fail('Choose one of your landlord\'s payment options.');
                }
            }],
            'amount' => ['required', 'numeric', 'min:1', 'max:9999999', 'decimal:0,2'],
            'reference' => ['required', 'string', $isMpesa ? 'regex:/^[A-Z0-9]{10}$/' : 'regex:/^[A-Z0-9\/\-]{4,50}$/'],
            'payment_date' => ['required', Rule::date()->format('Y-m-d')->beforeOrEqual(now('Africa/Nairobi')->toDateString())],
        ];
    }

    public function messages(): array
    {
        return [
            'reference.regex' => $this->account()?->method() === 'mpesa'
                ? 'Enter the 10-character M-Pesa code from your confirmation SMS.'
                : 'Enter the bank reference using letters, numbers, dashes or slashes only.',
            'payment_date.before_or_equal' => 'The payment date cannot be in the future.',
        ];
    }

    public function account(): ?PaymentAccount
    {
        if (! is_numeric($this->input('payment_account_id'))) {
            return null;
        }

        return $this->selectedAccount ??= PaymentAccount::payable()
            ->forProperty($this->route('rent')->property)
            ->find((int) $this->input('payment_account_id'));
    }
}
