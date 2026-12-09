<?php

namespace App\Http\Requests\Staff;

use App\Enums\IssueStatus;
use App\Models\Issue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAssignedIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        $issue = $this->route('issue');

        return $issue instanceof Issue && ($this->user()?->can('updateAssignedWorkflow', $issue) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['work_note' => trim((string) $this->input('work_note'))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(IssueStatus::values())],
            'work_note' => ['required', 'string', 'min:3', 'max:2000'],
            'priority' => ['prohibited'],
            'assigned_to' => ['prohibited'],
            'reporter_id' => ['prohibited'],
            'category_id' => ['prohibited'],
            'location_id' => ['prohibited'],
            'admin_note' => ['prohibited'],
            'resolution_note' => ['prohibited'],
            'title' => ['prohibited'],
            'description' => ['prohibited'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach (['priority', 'assigned_to', 'reporter_id', 'category_id', 'location_id', 'admin_note', 'resolution_note', 'title', 'description'] as $field) {
                if ($this->exists($field) && ! $validator->errors()->has($field)) {
                    $validator->errors()->add($field, "The {$field} field cannot be changed by maintenance staff.");
                }
            }

            /** @var Issue $issue */
            $issue = $this->route('issue');
            $current = IssueStatus::tryFrom((string) $issue->status);
            if (! $current || ! in_array((string) $this->input('status'), $current->staffTransitions(), true)) {
                $validator->errors()->add('status', 'Maintenance staff cannot make that status change from the current state.');
            }
        });
    }
}
