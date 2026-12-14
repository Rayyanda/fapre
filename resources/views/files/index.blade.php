{{-- resources/views/files/index.blade.php --}}
@extends('layouts.app')
@section('content')
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item">
                    <a href="{{ route('files.index', ['unit' => $unit->id]) }}">{{ $unit->name }}</a>
                </li>
                @foreach($breadcrumbs as $b)
                    <li class="breadcrumb-item {{ $loop->last ? 'active' : '' }}">
                        @if($loop->last) {{ $b->name }}
                        @else <a href="{{ route('files.index', $b) }}">{{ $b->name }}</a> @endif
                    </li>
                @endforeach
            </ol>
        </nav>

        @if(auth()->user()->canWrite())
        <div class="d-flex gap-2">
            <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#folderModal">
                <i class="bi bi-folder-plus"></i> Folder
            </button>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadModal">
                <i class="bi bi-upload"></i> Upload
            </button>
        </div>
        @endif
    </div>

    @if($units->isNotEmpty())
    <form method="GET" action="{{ route('files.index') }}" class="mb-3">
        <select name="unit" class="form-select" onchange="this.form.submit()">
            @foreach($units as $u)
                <option value="{{ $u->id }}" @selected($u->id === $unit->id)>{{ $u->code }} - {{ $u->name }}</option>
            @endforeach
        </select>
    </form>
    @endif

    @include('partials.alerts')

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr><th>Nama</th><th class="d-none d-md-table-cell">Pengunggah</th><th class="d-none d-md-table-cell">Ukuran</th><th class="d-none d-md-table-cell">Tanggal</th><th></th></tr>
            </thead>
            <tbody>
            @forelse($folders as $f)
                <tr>
                    <td><a href="{{ route('files.index', $f) }}" class="text-decoration-none"><i class="bi bi-folder-fill text-warning me-2"></i>{{ $f->name }}</a></td>
                    <td class="d-none d-md-table-cell">-</td>
                    <td class="d-none d-md-table-cell">-</td>
                    <td class="d-none d-md-table-cell">{{ $f->created_at->format('d M Y') }}</td>
                    <td class="text-end">
                        @if(auth()->user()->isSuperadmin() || auth()->user()->isUnitAdmin())
                        <form method="POST" action="{{ route('folders.destroy', $f) }}" onsubmit="return confirm('Hapus folder ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        @endif
                    </td>
                </tr>
            @empty
            @endforelse

            @foreach($files as $file)
                <tr>
                    <td><i class="bi bi-file-earmark me-2"></i>{{ $file->name }}</td>
                    <td class="d-none d-md-table-cell">{{ $file->uploader->name ?? '-' }}</td>
                    <td class="d-none d-md-table-cell">{{ $file->size ? round($file->size / 1024) . ' KB' : '-' }}</td>
                    <td class="d-none d-md-table-cell">{{ $file->created_at->format('d M Y') }}</td>
                    <td class="text-end">
                        <div class="d-flex gap-1 justify-content-end">
                            <a href="{{ route('files.download', $file) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i></a>
                            @if(auth()->user()->canWrite() && (auth()->user()->isSuperadmin() || auth()->user()->isUnitAdmin() || $file->uploaded_by === auth()->id()))
                            <form method="POST" action="{{ route('files.destroy', $file) }}" onsubmit="return confirm('Hapus file ini?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach

            @if($folders->isEmpty() && $files->isEmpty())
                <tr><td colspan="5" class="text-center text-muted py-4">Folder kosong.</td></tr>
            @endif
            </tbody>
        </table>
    </div>
</div>

{{-- Modal folder --}}
<div class="modal fade" id="folderModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('files.folder.store') }}" class="modal-content">
            @csrf
            <input type="hidden" name="unit_id" value="{{ $unit->id }}">
            <input type="hidden" name="parent_id" value="{{ $folder?->id }}">
            <div class="modal-header">
                <h5 class="modal-title">Folder Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" name="name" class="form-control" placeholder="Nama folder" required>
            </div>
            <div class="modal-footer"><button class="btn btn-primary">Buat</button></div>
        </form>
    </div>
</div>

{{-- Modal upload --}}
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('files.upload') }}" enctype="multipart/form-data" class="modal-content" id="uploadForm">
            @csrf
            <input type="hidden" name="unit_id" value="{{ $unit->id }}">
            <input type="hidden" name="folder_id" value="{{ $folder?->id }}">
            <div class="modal-header">
                <h5 class="modal-title">Upload File</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="file" name="files[]" class="form-control" multiple required>
                <div class="form-text">Maks. 10 file, 50 MB per file.</div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-primary" id="uploadBtn">Upload</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
document.getElementById('uploadForm').addEventListener('submit', function () {
    const b = document.getElementById('uploadBtn');
    b.disabled = true;
    b.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Mengunggah...';
});
</script>
@endpush
@endsection
