<?php

namespace App\Http\Requests\Utility;

use App\Models\Utility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveUtilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $utility = $this->route('utility');

        return $utility
            ? $this->user()->can('update', $utility)
            : $this->user()->can('manage', [Utility::class, $this->route('property')]);
    }

    public function rules(): array
    {
        $utility = $this->route('utility');
        $propertyId = $utility?->property_id ?? $this->route('property')->id;
        $types = $utility?->charges()->exists()
            ? [$utility->billing_type]
            : [Utility::TYPE_FIXED, Utility::TYPE_METERED];

        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('utilities')->where('property_id', $propertyId)->ignore($utility)],
            'billing_type' => ['required', Rule::in($types)],
            'rate' => ['required', 'numeric', 'gt:0', 'max:1000000', 'decimal:0,2'],
            'measure' => ['nullable', 'string', 'max:20'],
            'units' => ['nullable', 'array'],
            'units.*' => ['integer', Rule::exists('units', 'id')->where('property_id', $propertyId)],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'This property already has a utility with that name.',
            'billing_type.in' => 'The billing type cannot change once this utility has been billed.',
        ];
    }

    public function utilityData(): array
    {
        $data = $this->safe()->only(['name', 'billing_type', 'rate', 'measure', 'is_active']);

        if ($data['billing_type'] === Utility::TYPE_FIXED) {
            $data['measure'] = null;
        }

        return $data;
    }
}
