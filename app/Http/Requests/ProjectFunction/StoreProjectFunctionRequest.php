<?php

namespace App\Http\Requests\ProjectFunction;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectFunctionRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorization dilakukan melalui ProjectPolicy.
        return true;
    }

    public function rules(): array
    {
        $projectId = $this->getProjectId();

        return [
            'department_id' => [
                'required',
                'integer',
                Rule::exists('departments', 'id'),
                Rule::unique('project_functions', 'department_id')
                    ->where(fn ($query) => $query->where('project_id', $projectId)),
            ],

            'function_lead_id' => [
                'required',
                'integer',
                Rule::exists('employees', 'id'),
            ],
        ];
    }

    private function getProjectId(): ?int
    {
        $project = $this->route('project');

        if (is_object($project) && method_exists($project, 'getKey')) {
            return (int) $project->getKey();
        }

        return is_numeric($project) ? (int) $project : null;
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
