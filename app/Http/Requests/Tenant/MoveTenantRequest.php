<?php

namespace App\Http\Requests\Tenant;

use App\Models\Property;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MoveTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('tenant'));
    }

    public function rules(): array
    {
        $propertyIds = Property::where('user_id', $this->user()->id)->where('status', 'active')->pluck('id');
        $reading = ['nullable', 'numeric', 'min:0', 'max:99999999', 'decimal:0,3'];

        return [
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')->whereIn('property_id', $propertyIds)],
            'moved_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'final_readings' => ['nullable', 'array'],
            'final_readings.*' => ['array'],
            'final_readings.*.previous' => $reading,
            'final_readings.*.current' => $reading,
            'starting_readings' => ['nullable', 'array'],
            'starting_readings.*' => $reading,
        ];
    }

    public function messages(): array
    {
        return ['unit_id.exists' => 'Choose a vacant unit in one of your active properties.'];
    }

    public function attributes(): array
    {
        return [
            'unit_id' => 'new unit',
            'moved_on' => 'moving date',
            'final_readings.*.previous' => 'previous reading',
            'final_readings.*.current' => 'final reading',
            'starting_readings.*' => 'starting reading',
        ];
    }
}
