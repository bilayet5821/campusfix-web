<?php

namespace App\Http\Requests\Auth;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'student_id' => $this->filled('student_id') ? trim((string) $this->input('student_id')) : null,
            'phone' => $this->filled('phone') ? trim((string) $this->input('phone')) : null,
            'department_id' => $this->filled('department_id') ? $this->input('department_id') : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $publicRoles = [
            UserRole::Student->value,
            UserRole::Teacher->value,
            UserRole::Staff->value,
        ];

        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            'role' => ['required', 'string', Rule::in($publicRoles)],
            'department_id' => [
                'required',
                'integer',
                Rule::exists('departments', 'id')->where('is_active', true),
            ],
            'student_id' => [
                'nullable',
                'required_if:role,'.UserRole::Student->value,
                Rule::prohibitedIf(fn (): bool => $this->input('role') !== UserRole::Student->value),
                'string',
                'max:40',
                'unique:users,student_id',
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => [
                'required',
                'confirmed',
                Password::min(12)->mixedCase()->letters()->numbers()->symbols(),
            ],
            'terms' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'role.in' => 'Only Student, Teacher, or Maintenance Staff registration is available.',
            'student_id.required_if' => 'Student ID is required for Student registration.',
            'student_id.prohibited' => 'Student ID may only be supplied for Student registration.',
            'department_id.exists' => 'Select an active department.',
        ];
    }
}
