<?php

namespace App\Http\Requests\Admin;

use App\Enums\FeaturePermission;
use Illuminate\Foundation\Http\FormRequest;

class ManageRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission(FeaturePermission::ManageUsers) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
