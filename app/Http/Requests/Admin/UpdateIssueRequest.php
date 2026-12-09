<?php

namespace App\Http\Requests\Admin;

use App\Enums\FeaturePermission;
use App\Enums\IssuePriority;
use App\Enums\IssueStatus;
use App\Models\Issue;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        $issue = $this->route('issue');

        return $issue instanceof Issue && ($this->user()?->can('updateAdmin', $issue) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];
        if ($this->has('assigned_to')) {
            $normalized['assigned_to'] = $this->filled('assigned_to') ? $this->input('assigned_to') : null;
        }
        foreach (['admin_note', 'resolution_note'] as $field) {
            if ($this->has($field)) {
                $normalized[$field] = $this->filled($field) ? trim((string) $this->input($field)) : null;
            }
        }
        $this->merge($normalized);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $user = $this->user();

        return [
            'status' => [Rule::prohibitedIf(! $user?->hasPermission(FeaturePermission::ManageIssueWorkflow)), 'sometimes', 'required', 'string', Rule::in(IssueStatus::values())],
            'priority' => [Rule::prohibitedIf(! $user?->hasPermission(FeaturePermission::ManageIssuePriority)), 'sometimes', 'required', 'string', Rule::in(IssuePriority::values())],
            'assigned_to' => [
                Rule::prohibitedIf(! $user?->hasPermission(FeaturePermission::ManageIssueAssignment)),
                'sometimes',
                'nullable',
                'integer',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value !== null && ! User::assignable()->whereKey((int) $value)->exists()) {
                        $fail('Issues can only be assigned to active maintenance staff.');
                    }
                },
            ],
            'admin_note' => [Rule::prohibitedIf(! $user?->hasPermission(FeaturePermission::ManageAdminNotes)), 'sometimes', 'nullable', 'string', 'max:2000'],
            'resolution_note' => [Rule::prohibitedIf(! $user?->hasPermission(FeaturePermission::ManageIssueWorkflow)), 'sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var Issue $issue */
            $issue = $this->route('issue');
            if (! $this->has('status') || $validator->errors()->has('status')) {
                return;
            }

            $current = IssueStatus::tryFrom((string) $issue->status);
            if (! $current || ! in_array((string) $this->input('status'), $current->administratorTransitions(), true)) {
                $validator->errors()->add('status', 'That status change is not allowed from the issue\'s current state.');
            }
        });
    }
}
