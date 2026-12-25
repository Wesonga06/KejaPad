<?php

namespace App\Http\Requests\PaymentAccount;

use App\Models\PaymentAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePaymentAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        $account = $this->route('paymentAccount');

        return $account
            ? $this->user()->can('update', $account)
            : $this->user()->can('create', PaymentAccount::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->number)) {
            $this->merge(['number' => preg_replace('/[\s+\-]+/', '', $this->number)]);
        }
    }

    public function rules(): array
    {
        $format = match ($this->input('type')) {
            PaymentAccount::TYPE_MPESA_NUMBER, PaymentAccount::TYPE_POCHI => '/^(0|254)(7|1)\d{8}$/',
            PaymentAccount::TYPE_TILL, PaymentAccount::TYPE_PAYBILL => '/^\d{5,8}$/',
            default => '/^[A-Za-z0-9]{5,30}$/',
        };

        return [
            'property_id' => ['sometimes', 'nullable', 'bail', 'integer', Rule::exists('properties', 'id')
                ->where('user_id', $this->user()->id)
                ->where(fn ($q) => $q->whereNull('deleted_at')->orWhere('id', $this->route('paymentAccount')?->property_id))],
            'type' => ['required', Rule::in(array_keys(PaymentAccount::TYPES))],
            'account_name' => ['required', 'string', 'max:100'],
            'number' => ['required', 'string', 'regex:'.$format],
            'account_reference' => ['nullable', 'required_if:type,'.PaymentAccount::TYPE_PAYBILL, 'string', 'max:60'],
            'bank_name' => ['nullable', 'required_if:type,'.PaymentAccount::TYPE_BANK, 'string', 'max:60'],
            'is_active' => ['sometimes', 'boolean'],
            'current_password' => ['required', 'current_password'],
        ];
    }

    public function messages(): array
    {
        return [
            'property_id.*' => 'Choose one of your properties, or all properties.',
            'number.regex' => 'Enter a valid number for the selected payment type.',
            'account_reference.required_if' => 'Tell tenants which account number to use with the paybill.',
            'bank_name.required_if' => 'Enter the bank name.',
            'current_password.required' => 'Enter your password to save payment details.',
        ];
    }

    public function accountData(): array
    {
        $data = $this->safe()->only(['property_id', 'type', 'account_name', 'number', 'account_reference', 'bank_name', 'is_active']);

        if ($data['type'] !== PaymentAccount::TYPE_PAYBILL) {
            $data['account_reference'] = null;
        }

        if ($data['type'] !== PaymentAccount::TYPE_BANK) {
            $data['bank_name'] = null;
        }

        return $data;
    }
}
