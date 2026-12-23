<?php

namespace App\Http\Requests\Utility;

use App\Models\Utility;

class RecordUtilityChargesRequest extends UtilityPeriodRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('record', [Utility::class, $this->route('property')]);
    }

    public function rules(): array
    {
        return [
            'period' => ['required', ...array_slice(parent::rules()['period'], 1)],
            'readings' => ['nullable', 'array'],
            'readings.*' => ['array'],
            'readings.*.*' => ['array'],
            'readings.*.*.current' => ['nullable', 'numeric', 'min:0', 'max:99999999', 'decimal:0,3'],
            'readings.*.*.previous' => ['nullable', 'numeric', 'min:0', 'max:99999999', 'decimal:0,3'],
            'fixed' => ['nullable', 'array'],
            'fixed.*' => ['array'],
            'fixed.*.*' => ['integer'],
        ];
    }

    public function attributes(): array
    {
        return [
            'readings.*.*.current' => 'new reading',
            'readings.*.*.previous' => 'previous reading',
        ];
    }
}
