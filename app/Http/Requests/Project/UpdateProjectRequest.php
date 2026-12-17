<?php

namespace App\Http\Requests\Project;

use App\Models\Project\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');
    
        if (! $project instanceof \App\Models\Project\Project) {
            return false;
        }
    
        return $this->user()?->can('update', $project) ?? false;
    }

    public function rules(): array
    {
        $project = $this->route('project');

        $projectId = $project instanceof Project
            ? $project->getKey()
            : $project;

        return [
            'project_code' => [
                'sometimes',
                'required',
                'string',
                'max:30',
                Rule::unique('projects', 'project_code')->ignore($projectId),
            ],

            'name' => [
                'sometimes',
                'required',
                'string',
                'max:150',
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'objectives' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'scope' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'project_manager_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('employees', 'id'),
            ],

            'start_date' => [
                'sometimes',
                'required',
                'date',
            ],

            'end_date' => [
                'sometimes',
                'required',
                'date',
            ],

            'priority' => [
                'sometimes',
                'required',
                Rule::in(['low', 'medium', 'high', 'critical']),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'project_code.unique' => 'Kode project sudah digunakan.',
            'name.required' => 'Nama project wajib diisi.',
            'project_manager_id.exists' => 'Project Manager tidak ditemukan.',
            'end_date.date' => 'Format tanggal selesai tidak valid.',
            'priority.in' => 'Prioritas project tidak valid.',
        ];
    }
}
