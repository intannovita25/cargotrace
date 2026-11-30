<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageOperations() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'exception_type' => ['required', 'string', Rule::in(config('cargotrace.exception_types'))],
            'severity' => ['required', 'string', Rule::in(config('cargotrace.exception_severities'))],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:1500'],
            'detected_at' => ['nullable', 'date'],
        ];
    }
}
