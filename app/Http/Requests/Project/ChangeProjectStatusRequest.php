<?php

namespace App\Http\Requests\Project;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeProjectStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');
    
        if (! $project instanceof \App\Models\Project\Project) {
            return false;
        }
    
        return $this->user()?->can('close', $project) ?? false;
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
                    'on_hold',
                    'completed',
                    'cancelled',
                ]),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status project wajib dipilih.',
            'status.in' => 'Status project tidak valid.',
        ];
    }
}
