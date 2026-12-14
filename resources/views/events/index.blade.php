{{-- resources/views/events/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Event')
@section('content')
<div class="container-fluid p-3 p-lg-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Event</h4>
        @can('event.manage')
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#eventModal">
            <i class="bi bi-plus-lg"></i> Event Baru
        </button>
        @endcan
    </div>

    @include('partials.alerts')

    <div class="row g-3">
        @forelse($events as $e)
        <div class="col-12 col-md-6 col-xl-4">
            <div class="card h-100 shadow-sm border-0">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <h5 class="card-title">{{ $e->title }}</h5>
                        <span class="badge {{ $e->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $e->status }}</span>
                    </div>
                    <p class="text-muted small mb-2">{{ \Illuminate\Support\Str::limit($e->description, 100) }}</p>
                    <div class="small text-muted">
                        <i class="bi bi-calendar-event me-1"></i>
                        Deadline: {{ $e->due_date?->format('d M Y') ?? '-' }}
                    </div>
                    <div class="small text-muted">
                        <i class="bi bi-list-check me-1"></i>{{ $e->requirements_count }} kebutuhan dokumen
                    </div>
                </div>
                <div class="card-footer bg-transparent border-0 pb-3">
                    <a href="{{ route('events.show', $e) }}" class="btn btn-outline-primary btn-sm w-100">Buka</a>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12"><div class="text-center text-muted py-5">Belum ada event.</div></div>
        @endforelse
    </div>
</div>

@can('event.manage')
<div class="modal fade" id="eventModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('events.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Event Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Judul</label>
                    <input type="text" name="title" class="form-control" placeholder="mis. Akreditasi Prodi 2026" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="description" rows="3" class="form-control"></textarea>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label">Mulai</label>
                        <input type="date" name="start_date" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Deadline</label>
                        <input type="date" name="due_date" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer"><button class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>
@endcan
@endsection