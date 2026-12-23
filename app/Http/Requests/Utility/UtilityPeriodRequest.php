<?php

namespace App\Http\Requests\Utility;

use Illuminate\Foundation\Http\FormRequest;

class UtilityPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'property_id' => ['nullable', 'integer'],
            'period' => ['nullable', 'date_format:Y-m', 'after_or_equal:2000-01', 'before_or_equal:'.now()->format('Y-m')],
        ];
    }

    public function month(): int
    {
        return (int) substr($this->period(), 5, 2);
    }

    public function year(): int
    {
        return (int) substr($this->period(), 0, 4);
    }

    public function period(): string
    {
        return $this->validated('period') ?? now()->format('Y-m');
    }
}
