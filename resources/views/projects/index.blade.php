@extends('layouts.app')

@section('title', 'Daftar Project')

@section('content')

<div class="page-header">
    <div>
        <h1>Project Management</h1>
        <p class="text-muted">Daftar seluruh project sesuai hak akses Anda.</p>
    </div>

    @can('create', \App\Models\Project\Project::class)
        <a href="{{ route('projects.create') }}" class="btn btn-primary">
            + Tambah Project
        </a>
    @endcan
</div>

<div class="card">

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Project</th>
                    <th>Project Manager</th>
                    <th>Prioritas</th>
                    <th>Status</th>
                    <th>Tanggal Mulai</th>
                    <th>Tanggal Selesai</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($projects as $project)
                    <tr>
                        <td>{{ $project->project_code }}</td>

                        <td>
                            <strong>{{ $project->name }}</strong>
                        </td>

                        <td>
                            {{ $project->projectManager?->name ?? '-' }}
                        </td>

                        <td>
                            <span class="badge">
                                {{ ucfirst($project->priority) }}
                            </span>
                        </td>

                        <td>
                            <span class="badge">
                                {{ ucfirst(str_replace('_', ' ', $project->status)) }}
                            </span>
                        </td>

                        <td>
                            {{ $project->start_date?->format('d-m-Y') ?? '-' }}
                        </td>

                        <td>
                            {{ $project->end_date?->format('d-m-Y') ?? '-' }}
                        </td>

                        <td>
                            <a
                                href="{{ route('projects.show', $project) }}"
                                class="btn btn-primary"
                            >
                                Detail
                            </a>

                            @can('update', $project)
                                <a
                                    href="{{ route('projects.edit', $project) }}"
                                    class="btn btn-secondary"
                                >
                                    Edit
                                </a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center">
                            Belum ada project.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $projects->links() }}

</div>

@endsection
