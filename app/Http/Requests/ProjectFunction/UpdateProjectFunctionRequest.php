<?php

namespace App\Http\Requests\ProjectFunction;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProjectFunctionRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorization dilakukan melalui ProjectPolicy.
        return true;
    }

    public function rules(): array
    {
        $projectFunction = $this->getProjectFunction();
        $projectId = $projectFunction?->project_id;
        $projectFunctionId = $projectFunction?->getKey();

        $departmentRules = [
            'sometimes',
            'required',
            'integer',
            Rule::exists('departments', 'id'),
        ];

        if ($projectId && $projectFunctionId) {
            $departmentRules[] = Rule::unique(
                'project_functions',
                'department_id'
            )
                ->where(fn ($query) => $query->where('project_id', $projectId))
                ->ignore($projectFunctionId);
        }

        return [
            'department_id' => $departmentRules,

            'function_lead_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('employees', 'id'),
            ],
        ];
    }

    private function getProjectFunction(): ?object
    {
        $projectFunction = $this->route('projectFunction')
            ?? $this->route('project_function');

        if (
            is_object($projectFunction)
            && method_exists($projectFunction, 'getKey')
        ) {
            return $projectFunction;
        }

        return null;
    }

    public function messages(): array
    {
        return [
            'department_id.required' => 'Departemen wajib dipilih.',
            'department_id.exists' => 'Departemen tidak ditemukan.',
            'department_id.unique' => 'Departemen tersebut sudah terdaftar pada project ini.',
            'function_lead_id.required' => 'Function Lead wajib dipilih.',
            'function_lead_id.exists' => 'Function Lead tidak ditemukan.',
        ];
    }
}
