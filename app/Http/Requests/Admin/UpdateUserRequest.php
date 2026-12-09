<?php

namespace App\Http\Requests\Admin;

use App\Enums\FeaturePermission;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission(FeaturePermission::ManageUsers) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => strtolower(trim((string) $this->input('email'))),
            'student_id' => $this->filled('student_id') ? trim((string) $this->input('student_id')) : null,
            'phone' => $this->filled('phone') ? trim((string) $this->input('phone')) : null,
            'department_id' => $this->filled('department_id') ? $this->input('department_id') : null,
            'password' => $this->filled('password') ? $this->input('password') : null,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $managedUser */
        $managedUser = $this->route('user');

        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'role' => ['required', 'string', Rule::in(UserRole::values())],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($managedUser->id),
            ],
            'student_id' => [
                'nullable',
                'required_if:role,'.UserRole::Student->value,
                'string',
                'max:40',
                Rule::unique('users', 'student_id')->ignore($managedUser->id),
            ],
            'department_id' => [
                'nullable',
                'integer',
                Rule::exists('departments', 'id')->where('is_active', true),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(FeaturePermission::values())],
            'is_active' => ['boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var User $managedUser */
            $managedUser = $this->route('user');
            $actor = $this->user();

            if (! $actor) {
                return;
            }

            $role = (string) $this->input('role');
            $permissions = $this->input('permissions', []);
            if (is_array($permissions)) {
                $invalid = array_diff($permissions, FeaturePermission::allowedForRole($role));
                if ($invalid !== []) {
                    $validator->errors()->add('permissions', 'The selected role cannot be granted one or more of these permissions.');
                }

                if ($role === UserRole::Staff->value
                    && in_array(FeaturePermission::UpdateAssignedIssues->value, $permissions, true)
                    && ! in_array(FeaturePermission::ViewAssignedIssues->value, $permissions, true)) {
                    $validator->errors()->add('permissions', 'Updating assigned work requires permission to view assigned work.');
                }

                $adminManagement = [
                    FeaturePermission::ManageIssueWorkflow->value,
                    FeaturePermission::ManageIssuePriority->value,
                    FeaturePermission::ManageIssueAssignment->value,
                    FeaturePermission::ManageAdminNotes->value,
                ];
                if ($role === UserRole::Admin->value
                    && array_intersect($adminManagement, $permissions) !== []
                    && ! in_array(FeaturePermission::ViewAllIssues->value, $permissions, true)) {
                    $validator->errors()->add('permissions', 'Issue-management permissions require permission to view all issues.');
                }
            }

            $willBeUsableAdmin = $role === UserRole::Admin->value
                && $this->boolean('is_active')
                && is_array($permissions)
                && in_array(FeaturePermission::ManageUsers->value, $permissions, true);

            $isCurrentlyUsableAdmin = $managedUser->isAdmin()
                && $managedUser->is_active
                && $managedUser->hasPermission(FeaturePermission::ManageUsers);

            if ($isCurrentlyUsableAdmin && ! $willBeUsableAdmin) {
                $anotherUsableAdminExists = User::query()
                    ->whereKeyNot($managedUser->id)
                    ->where('role', UserRole::Admin->value)
                    ->where('is_active', true)
                    ->get()
                    ->contains(fn (User $user): bool => $user->hasPermission(FeaturePermission::ManageUsers));

                if (! $anotherUsableAdminExists) {
                    $validator->errors()->add('is_active', 'The last active administrator with user-management access cannot be disabled or demoted.');
                }
            }

            if ($managedUser->id !== $actor->id) {
                return;
            }

            if (! $this->boolean('is_active')) {
                $validator->errors()->add('is_active', 'You cannot deactivate your own administrator account.');
            }

            if ($role !== UserRole::Admin->value) {
                $validator->errors()->add('role', 'You cannot change your own administrator role.');
            }

            if (! is_array($permissions) || ! in_array(FeaturePermission::ManageUsers->value, $permissions, true)) {
                $validator->errors()->add('permissions', 'You cannot revoke your own User & Access Management permission.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_id.required_if' => 'Student ID is required for a student account.',
            'permissions.*.in' => 'One or more selected feature permissions are invalid.',
        ];
    }
}
