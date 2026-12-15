<?php

namespace App\Http\Requests\Milestone;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeMilestoneStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorization dilakukan melalui ProjectPolicy.
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in([
                    'planned',
                    'in_progress',
                    'completed',
                    'cancelled',
                ]),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status milestone wajib dipilih.',
            'status.string' => 'Status milestone harus berupa teks.',
            'status.in' => 'Status milestone tidak valid.',
        ];
    }
}
