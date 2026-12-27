<?php

namespace App\Http\Requests\Organisation;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('super_admin', 'sbu_admin') ?? false;
    }

    public function rules(): array
    {
        $isSuper = $this->user()->hasRole('super_admin');
        $allowedRoles = $isSuper
            ? ['super_admin', 'sbu_admin', 'hod', 'project_manager', 'employee']
            : ['hod', 'project_manager', 'employee']; // SBU Admin cannot create Super/SBU Admins

        return [
            'employee_id' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'employee_id')],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')],
            'designation' => ['nullable', 'string', 'max:120'],
            'role_slug' => ['required', Rule::in($allowedRoles)],
            'sbu_id' => [$isSuper ? 'nullable' : 'prohibited', 'exists:sbus,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'manager_id' => ['nullable', 'exists:users,id'],
        ];
    }
}
