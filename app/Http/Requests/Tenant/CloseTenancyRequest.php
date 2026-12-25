<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

class CloseTenancyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('deactivate', $this->route('tenant'));
    }

    public static function closingRules(): array
    {
        $reading = ['nullable', 'numeric', 'min:0', 'max:99999999', 'decimal:0,3'];

        return [
            'acknowledged' => ['nullable', 'string', 'max:100'],
            'final_readings' => ['nullable', 'array'],
            'final_readings.*' => ['array'],
            'final_readings.*.previous' => $reading,
            'final_readings.*.current' => $reading,
        ];
    }

    public static function closingAttributes(): array
    {
        return [
            'final_readings.*.previous' => 'previous reading',
            'final_readings.*.current' => 'final reading',
        ];
    }

    public function rules(): array
    {
        return self::closingRules() + [
            'moved_out_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }

    public function attributes(): array
    {
        return self::closingAttributes() + ['moved_out_on' => 'move-out date'];
    }
}
