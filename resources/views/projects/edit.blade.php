@extends('layouts.app')

@section('title', 'Edit Project')

@section('content')

<div class="page-header">
    <div>
        <h1>Edit Project</h1>
        <p class="text-muted">
            {{ $project->project_code }} - {{ $project->name }}
        </p>
    </div>

    <a href="{{ route('projects.show', $project) }}" class="btn btn-secondary">
        Kembali
    </a>
</div>

<div class="card">

    <form
        action="{{ route('projects.update', $project) }}"
        method="POST"
    >
        @csrf
        @method('PUT')

        <div class="form-group">
            <label for="project_code">Kode Project *</label>
            <input
                type="text"
                id="project_code"
                name="project_code"
                value="{{ old('project_code', $project->project_code) }}"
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
                value="{{ old('name', $project->name) }}"
                maxlength="150"
                required
            >
        </div>

        <div class="form-group">
            <label for="description">Deskripsi</label>
            <textarea
                id="description"
                name="description"
            >{{ old('description', $project->description) }}</textarea>
        </div>

        <div class="form-group">
            <label for="objectives">Tujuan Project</label>
            <textarea
                id="objectives"
                name="objectives"
            >{{ old('objectives', $project->objectives) }}</textarea>
        </div>

        <div class="form-group">
            <label for="scope">Ruang Lingkup</label>
            <textarea
                id="scope"
                name="scope"
            >{{ old('scope', $project->scope) }}</textarea>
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
                        @selected(
                            old('project_manager_id', $project->project_manager_id)
                            == $employee->id
                        )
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
                value="{{ old('start_date', $project->start_date?->format('Y-m-d')) }}"
                required
            >
        </div>

        <div class="form-group">
            <label for="end_date">Tanggal Selesai *</label>
            <input
                type="date"
                id="end_date"
                name="end_date"
                value="{{ old('end_date', $project->end_date?->format('Y-m-d')) }}"
                required
            >
        </div>

        <div class="form-group">
            <label for="priority">Prioritas *</label>
            <select id="priority" name="priority" required>
                <option value="">-- Pilih Prioritas --</option>

                <option
                    value="low"
                    @selected(old('priority', $project->priority) === 'low')
                >
                    Low
                </option>

                <option
                    value="medium"
                    @selected(old('priority', $project->priority) === 'medium')
                >
                    Medium
                </option>

                <option
                    value="high"
                    @selected(old('priority', $project->priority) === 'high')
                >
                    High
                </option>

                <option
                    value="critical"
                    @selected(old('priority', $project->priority) === 'critical')
                >
                    Critical
                </option>
            </select>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                Simpan Perubahan
            </button>

            <a
                href="{{ route('projects.show', $project) }}"
                class="btn btn-secondary"
            >
                Batal
            </a>
        </div>

    </form>

</div>

@endsection
