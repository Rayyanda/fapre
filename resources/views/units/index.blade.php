{{-- resources/views/units/index.blade.php --}}
@extends('layouts.app')
@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Unit</h4>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#unitModal">
            <i class="bi bi-plus-lg"></i> Tambah Unit
        </button>
    </div>

    @include('partials.alerts')

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Kode</th><th>Nama</th><th>User</th><th>File</th><th></th></tr></thead>
            <tbody>
            @foreach($units as $u)
                <tr>
                    <td>{{ $u->code }}</td>
                    <td>{{ $u->name }}</td>
                    <td>{{ $u->users_count }}</td>
                    <td>{{ $u->files_count }}</td>
                    <td class="text-end">
                        <a href="{{ route('files.index', ['unit' => $u->id]) }}" class="btn btn-sm btn-outline-primary">Buka</a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="unitModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('units.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Tambah Unit</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Kode</label>
                    <input type="text" name="code" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nama Unit</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection