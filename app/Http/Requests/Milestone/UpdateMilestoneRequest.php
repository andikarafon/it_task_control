<?php

namespace App\Http\Requests\Milestone;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMilestoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorization dilakukan melalui ProjectPolicy.
        return true;
    }

    public function rules(): array
    {
        return [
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

            'weight' => [
                'sometimes',
                'required',
                'numeric',
                'gt:0',
                'lte:100',
            ],

            'start_date' => [
                'sometimes',
                'required',
                'date',
            ],

            'due_date' => [
                'sometimes',
                'required',
                'date',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama milestone wajib diisi.',
            'name.max' => 'Nama milestone maksimal 150 karakter.',
            'weight.required' => 'Bobot milestone wajib diisi.',
            'weight.numeric' => 'Bobot milestone harus berupa angka.',
            'weight.gt' => 'Bobot milestone harus lebih besar dari 0.',
            'weight.lte' => 'Bobot milestone tidak boleh melebihi 100.',
            'start_date.date' => 'Format tanggal mulai milestone tidak valid.',
            'due_date.date' => 'Format tanggal jatuh tempo milestone tidak valid.',
        ];
    }
}
