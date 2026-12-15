<?php

namespace App\Http\Requests\ProjectMember;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProjectMemberRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorization dilakukan melalui ProjectPolicy.
        return true;
    }

    public function rules(): array
    {
        return [
            'member_role' => [
                'required',
                'string',
                'max:30',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'member_role.required' => 'Role anggota project wajib diisi.',
            'member_role.string' => 'Role anggota harus berupa teks.',
            'member_role.max' => 'Role anggota maksimal 30 karakter.',
        ];
    }
}
