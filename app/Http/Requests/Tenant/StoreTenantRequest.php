<?php

namespace App\Http\Requests\Tenant;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Tenant::class);
    }

    public function rules(): array
    {
        return [
            'full_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'create_account' => 'nullable|boolean',
            'email' => [Rule::requiredIf($this->boolean('create_account')), 'nullable', 'email', 'max:255'],
            'password' => [Rule::requiredIf($this->boolean('create_account') && ! $this->existingAccount()), 'nullable', 'min:8', 'confirmed'],
            'national_id' => 'nullable|string|max:20',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:20',
            'property_id' => 'required|exists:properties,id',
            'unit_id' => 'required|exists:units,id',
            'move_in_date' => 'required|date',
            'lease_end_date' => 'nullable|date|after:move_in_date',
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Enter the tenant\'s email to give them a login.',
            'password.required' => 'No account uses this email yet. Set a password to create one.',
        ];
    }

    public function existingAccount(): bool
    {
        return is_string($this->email) && User::where('email', strtolower($this->email))->exists();
    }
}
