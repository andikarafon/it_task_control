<?php

namespace App\Http\Requests\Project;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(
            'create',
            \App\Models\Project\Project::class
        ) ?? false;
    }

    public function rules(): array
    {
        return [
            'project_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('projects', 'project_code'),
            ],

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'objectives' => [
                'nullable',
                'string',
            ],

            'scope' => [
                'nullable',
                'string',
            ],

            'project_manager_id' => [
                'required',
                'integer',
                Rule::exists('employees', 'id'),
            ],

            'start_date' => [
                'required',
                'date',
            ],

            'end_date' => [
                'required',
                'date',
                'after_or_equal:start_date',
            ],

            'priority' => [
                'required',
                Rule::in(['low', 'medium', 'high', 'critical']),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'project_code.required' => 'Kode project wajib diisi.',
            'project_code.unique' => 'Kode project sudah digunakan.',
            'name.required' => 'Nama project wajib diisi.',
            'project_manager_id.required' => 'Project Manager wajib dipilih.',
            'project_manager_id.exists' => 'Project Manager tidak ditemukan.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'end_date.required' => 'Tanggal selesai wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'priority.required' => 'Prioritas project wajib dipilih.',
            'priority.in' => 'Prioritas project tidak valid.',
        ];
    }
}
