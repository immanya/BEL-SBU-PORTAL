<?php

namespace App\Http\Requests\Milestones;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMilestoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! ($this->user()?->hasRole('employee') ?? true);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:180'],
            'description' => ['nullable', 'string', 'max:1500'],
            'due_date' => ['required', 'date'],
            'status' => ['required', Rule::in(['pending', 'in_progress', 'at_risk', 'completed'])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }
}
