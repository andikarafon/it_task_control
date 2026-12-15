<?php

namespace App\Http\Requests\Milestone;

use Illuminate\Foundation\Http\FormRequest;

class StoreMilestoneRequest extends FormRequest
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
                'required',
                'string',
                'max:150',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'weight' => [
                'required',
                'numeric',
                'gt:0',
                'lte:100',
            ],

            'start_date' => [
                'required',
                'date',
            ],

            'due_date' => [
                'required',
                'date',
                'after_or_equal:start_date',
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
            'start_date.required' => 'Tanggal mulai milestone wajib diisi.',
            'start_date.date' => 'Format tanggal mulai milestone tidak valid.',
            'due_date.required' => 'Tanggal jatuh tempo milestone wajib diisi.',
            'due_date.date' => 'Format tanggal jatuh tempo milestone tidak valid.',
            'due_date.after_or_equal' => 'Tanggal jatuh tempo tidak boleh sebelum tanggal mulai.',
        ];
    }
}
