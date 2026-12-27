<?php

namespace App\Http\Requests\Projects;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('super_admin', 'sbu_admin', 'hod') ?? false;
    }

    public function rules(): array
    {
        $isSuper = $this->user()->hasRole('super_admin');
        $isHod = $this->user()->hasRole('hod');

        return [
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('projects', 'code')],
            'name' => ['required', 'string', 'min:3', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sbu_id' => [$isSuper ? 'required' : 'prohibited', 'exists:sbus,id'],
            'department_id' => [$isHod ? 'prohibited' : 'required', 'exists:departments,id'],
            'project_manager_id' => ['nullable', 'exists:users,id'],
            'priority' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'start_date' => ['nullable', 'date'],
            'target_end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ];
    }
}
