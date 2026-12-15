<?php

namespace App\Http\Requests\ProjectMember;

use Illuminate\Foundation\Http\FormRequest;

class LeaveProjectMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorization dilakukan melalui ProjectPolicy.
        return true;
    }

    public function rules(): array
    {
        return [
            'left_at' => [
                'sometimes',
                'required',
                'date',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'left_at.required' => 'Tanggal keluar tidak boleh kosong.',
            'left_at.date' => 'Format tanggal keluar tidak valid.',
        ];
    }
}
