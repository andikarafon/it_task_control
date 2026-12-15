@extends('layouts.app')

@section('title', 'Tambah Project')

@section('content')

<div class="page-header">
    <div>
        <h1>Tambah Project</h1>
        <p class="text-muted">Buat project baru dalam sistem IT Task Control.</p>
    </div>

    <a href="{{ route('projects.index') }}" class="btn btn-secondary">
        Kembali
    </a>
</div>

<div class="card">

    <form action="{{ route('projects.store') }}" method="POST">
        @csrf

        <div class="form-group">
            <label for="project_code">Kode Project *</label>
            <input
                type="text"
                id="project_code"
                name="project_code"
                value="{{ old('project_code') }}"
                maxlength="30"
                required
            >
        </div>

        <div class="form-group">
            <label for="name">Nama Project *</label>
            <input
                type="text"
                id="name"
                name="name"
                value="{{ old('name') }}"
                maxlength="150"
                required
            >
        </div>

        <div class="form-group">
            <label for="description">Deskripsi</label>
            <textarea
                id="description"
                name="description"
            >{{ old('description') }}</textarea>
        </div>

        <div class="form-group">
            <label for="objectives">Tujuan Project</label>
            <textarea
                id="objectives"
                name="objectives"
            >{{ old('objectives') }}</textarea>
        </div>

        <div class="form-group">
            <label for="scope">Ruang Lingkup</label>
            <textarea
                id="scope"
                name="scope"
            >{{ old('scope') }}</textarea>
        </div>

        <div class="form-group">
            <label for="project_manager_id">Project Manager *</label>
            <select
                id="project_manager_id"
                name="project_manager_id"
                required
            >
                <option value="">-- Pilih Project Manager --</option>

                @foreach ($projectManagers as $employee)
                    <option
                        value="{{ $employee->id }}"
                        @selected(old('project_manager_id') == $employee->id)
                    >
                        {{ $employee->employee_code }}
                        - {{ $employee->name }}
                        ({{ $employee->position }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="start_date">Tanggal Mulai *</label>
            <input
                type="date"
                id="start_date"
                name="start_date"
                value="{{ old('start_date') }}"
                required
            >
        </div>

        <div class="form-group">
            <label for="end_date">Tanggal Selesai *</label>
            <input
                type="date"
                id="end_date"
                name="end_date"
                value="{{ old('end_date') }}"
                required
            >
        </div>

        <div class="form-group">
            <label for="priority">Prioritas *</label>
            <select id="priority" name="priority" required>
                <option value="">-- Pilih Prioritas --</option>

                <option value="low" @selected(old('priority') === 'low')>
                    Low
                </option>

                <option value="medium" @selected(old('priority') === 'medium')>
                    Medium
                </option>

                <option value="high" @selected(old('priority') === 'high')>
                    High
                </option>

                <option value="critical" @selected(old('priority') === 'critical')>
                    Critical
                </option>
            </select>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                Simpan Project
            </button>

            <a href="{{ route('projects.index') }}" class="btn btn-secondary">
                Batal
            </a>
        </div>

    </form>

</div>

@endsection
