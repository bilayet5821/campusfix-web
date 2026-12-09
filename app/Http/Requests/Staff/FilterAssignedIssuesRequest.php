<?php

namespace App\Http\Requests\Staff;

use App\Enums\FeaturePermission;
use App\Enums\IssuePriority;
use App\Enums\IssueStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterAssignedIssuesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission(FeaturePermission::ViewAssignedIssues) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', Rule::in(IssueStatus::values())],
            'priority' => ['nullable', 'string', Rule::in(IssuePriority::values())],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ];
    }
}
