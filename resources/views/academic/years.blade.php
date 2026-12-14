{{-- resources/views/academic/years.blade.php --}}
@extends('layouts.app')
@section('title', 'Tahun Ajaran')
@section('content')
<div class="container-fluid p-3 p-lg-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Tahun Ajaran</h4>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#yearModal">
            <i class="bi bi-plus-lg"></i> Tahun Ajaran
        </button>
    </div>

    @include('partials.alerts')

    <div class="row g-3">
        @forelse($years as $y)
        <div class="col-12 col-xl-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h5 class="mb-0">
                                {{ $y->name }}
                                @if($y->is_active)<span class="badge text-bg-success ms-2">Aktif</span>@endif
                            </h5>
                            <div class="text-muted small">{{ $y->start_date->format('d M Y') }} &ndash; {{ $y->end_date->format('d M Y') }}</div>
                        </div>
                        @unless($y->is_active)
                        <form method="POST" action="{{ route('years.activate', $y) }}" onsubmit="return confirm('Jadikan tahun ajaran ini aktif?')">
                            @csrf @method('PATCH')
                            <button class="btn btn-sm btn-outline-primary">Aktifkan</button>
                        </form>
                        @endunless
                    </div>

                    <hr>
                    <div class="fw-semibold mb-2">Semester</div>

                    @forelse($y->semesters as $s)
                        <div class="d-flex justify-content-between align-items-center py-1">
                            <div>
                                <span class="fw-semibold">{{ $s->name }}</span>
                                <span class="text-muted small ms-2">{{ $s->start_date->format('d M Y') }} &ndash; {{ $s->end_date->format('d M Y') }}</span>
                            </div>
                            <form method="POST" action="{{ route('semesters.destroy', $s) }}" onsubmit="return confirm('Hapus semester ini?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    @empty
                        <div class="text-muted small mb-2">Belum ada semester.</div>
                    @endforelse

                    <form method="POST" action="{{ route('semesters.store', $y) }}" class="row g-2 mt-2">
                        @csrf
                        <div class="col-12 col-md-3">
                            <select name="name" class="form-select form-select-sm" required>
                                <option value="Ganjil">Ganjil</option>
                                <option value="Genap">Genap</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3"><input type="date" name="start_date" class="form-control form-control-sm" required min="{{ $y->start_date->toDateString() }}" max="{{ $y->end_date->toDateString() }}"></div>
                        <div class="col-6 col-md-3"><input type="date" name="end_date" class="form-control form-control-sm" required min="{{ $y->start_date->toDateString() }}" max="{{ $y->end_date->toDateString() }}"></div>
                        <div class="col-12 col-md-3"><button class="btn btn-sm btn-primary w-100">Tambah</button></div>
                    </form>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12"><div class="text-center text-muted py-5">Belum ada tahun ajaran.</div></div>
        @endforelse
    </div>
</div>

<div class="modal fade" id="yearModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('years.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Tahun Ajaran Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nama</label>
                    <input type="text" name="name" class="form-control" placeholder="2026/2027" required>
                </div>
                <div class="row g-2">
                    <div class="col-6"><label class="form-label">Mulai</label><input type="date" name="start_date" class="form-control" required></div>
                    <div class="col-6"><label class="form-label">Selesai</label><input type="date" name="end_date" class="form-control" required></div>
                </div>
            </div>
            <div class="modal-footer"><button class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>
@endsection
