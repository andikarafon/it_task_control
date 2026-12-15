@extends('layouts.app')

@section('title', 'Detail Project')

@section('content')

<div class="page-header">
    <div>
        <h1>Detail Project</h1>
        <p class="text-muted">
            {{ $project->project_code }} - {{ $project->name }}
        </p>
    </div>

    <div class="form-actions">
        <a href="{{ route('projects.index') }}" class="btn btn-secondary">
            Kembali
        </a>

        @can('update', $project)
            <a href="{{ route('projects.edit', $project) }}" class="btn btn-primary">
                Edit Project
            </a>
        @endcan
    </div>
</div>

<div class="card">
    <h3>Informasi Project</h3>

    <table>
        <tbody>
            <tr>
                <th width="25%">Kode Project</th>
                <td>{{ $project->project_code }}</td>
            </tr>

            <tr>
                <th>Nama Project</th>
                <td>{{ $project->name }}</td>
            </tr>

            <tr>
                <th>Deskripsi</th>
                <td>{{ $project->description ?: '-' }}</td>
            </tr>

            <tr>
                <th>Tujuan</th>
                <td>{{ $project->objectives ?: '-' }}</td>
            </tr>

            <tr>
                <th>Ruang Lingkup</th>
                <td>{{ $project->scope ?: '-' }}</td>
            </tr>

            <tr>
                <th>Project Manager</th>
                <td>{{ $project->projectManager?->name ?? '-' }}</td>
            </tr>

            <tr>
                <th>Dibuat Oleh</th>
                <td>{{ $project->creator?->name ?? '-' }}</td>
            </tr>

            <tr>
                <th>Prioritas</th>
                <td>
                    <span class="badge">
                        {{ ucfirst($project->priority) }}
                    </span>
                </td>
            </tr>

            <tr>
                <th>Status</th>
                <td>
                    <span class="badge">
                        {{ ucfirst(str_replace('_', ' ', $project->status)) }}
                    </span>
                </td>
            </tr>

            <tr>
                <th>Tanggal Mulai</th>
                <td>{{ $project->start_date?->format('d-m-Y') ?? '-' }}</td>
            </tr>

            <tr>
                <th>Target Selesai</th>
                <td>{{ $project->end_date?->format('d-m-Y') ?? '-' }}</td>
            </tr>

            <tr>
                <th>Realisasi Selesai</th>
                <td>{{ $project->actual_end_date?->format('d-m-Y') ?? '-' }}</td>
            </tr>
        </tbody>
    </table>
</div>

<div class="card">
    <h3>Milestone Project</h3>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Nama Milestone</th>
                    <th>Status</th>
                    <th>Bobot</th>
                    <th>Tanggal Mulai</th>
                    <th>Target Selesai</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($project->milestones as $milestone)
                    <tr>
                        <td>{{ $milestone->name }}</td>

                        <td>
                            <span class="badge">
                                {{ ucfirst(str_replace('_', ' ', $milestone->status)) }}
                            </span>
                        </td>

                        <td>{{ number_format((float) $milestone->weight, 2) }}%</td>

                        <td>
                            {{ $milestone->start_date
                                ? \Illuminate\Support\Carbon::parse($milestone->start_date)->format('d-m-Y')
                                : '-' }}
                        </td>

                        <td>
                            {{ $milestone->due_date
                                ? \Illuminate\Support\Carbon::parse($milestone->due_date)->format('d-m-Y')
                                : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align:center">
                            Belum ada milestone.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@can('close', $project)
    @if (!in_array($project->status, ['completed', 'cancelled'], true))
        <div class="card">
            <h3>Perubahan Status Project</h3>

            <form
                action="{{ route('projects.change-status', $project) }}"
                method="POST"
            >
                @csrf
                @method('PATCH')

                <div class="form-group">
                    <label for="status">Status Tujuan</label>

                    <select name="status" id="status" required>
                        <option value="">-- Pilih Status --</option>

                        @if ($project->status === 'draft')
                            <option value="planned">Planned</option>
                        @endif

                        @if ($project->status === 'planned')
                            <option value="in_progress">In Progress</option>
                            <option value="on_hold">On Hold</option>
                            <option value="cancelled">Cancelled</option>
                        @endif

                        @if ($project->status === 'in_progress')
                            <option value="on_hold">On Hold</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        @endif

                        @if ($project->status === 'on_hold')
                            <option value="planned">Planned</option>
                            <option value="in_progress">In Progress</option>
                            <option value="cancelled">Cancelled</option>
                        @endif
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">
                    Ubah Status
                </button>
            </form>
        </div>
    @endif
@endcan

@endsection
