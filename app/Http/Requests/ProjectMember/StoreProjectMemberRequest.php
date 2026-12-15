<?php

namespace App\Http\Requests\ProjectMember;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorization dilakukan melalui ProjectPolicy.
        return true;
    }

    public function rules(): array
    {
        $projectId = $this->getProjectId();
        $employeeId = $this->input('employee_id');

        return [
            'employee_id' => [
                'required',
                'integer',
                Rule::exists('employees', 'id'),
                Rule::unique('project_members', 'active_employee_id')
                    ->where(fn ($query) => $query
                        ->where('project_id', $projectId)
                        ->where('active_employee_id', $employeeId)),
            ],

            'member_role' => [
                'required',
                'string',
                'max:30',
            ],

            'joined_at' => [
                'required',
                'date',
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
            'employee_id.required' => 'Employee wajib dipilih.',
            'employee_id.exists' => 'Employee tidak ditemukan.',
            'employee_id.unique' => 'Employee masih terdaftar sebagai anggota aktif project ini.',
            'member_role.required' => 'Role anggota project wajib diisi.',
            'member_role.max' => 'Role anggota maksimal 30 karakter.',
            'joined_at.required' => 'Tanggal bergabung wajib diisi.',
            'joined_at.date' => 'Format tanggal bergabung tidak valid.',
        ];
    }
}
