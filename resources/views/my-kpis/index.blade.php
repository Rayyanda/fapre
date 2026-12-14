{{-- resources/views/my-kpis/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Tugas Saya')
@section('content')
<div class="container-fluid p-3 p-lg-4">
    <div class="mb-3">
        <h4 class="mb-0">Tugas Saya</h4>
        <div class="text-muted small">Dokumen yang wajib Anda kumpulkan, tahun ajaran {{ $year?->name ?? '-' }}</div>
    </div>

    @include('partials.alerts')

    @if(! $year)
        <div class="alert alert-warning">Belum ada tahun ajaran aktif.</div>
    @elseif($progress['total'] === 0)
        <div class="card shadow-sm"><div class="card-body text-center text-muted py-5">
            <i class="bi bi-inbox fs-1"></i>
            <div class="mt-2">Belum ada dokumen yang wajib Anda kumpulkan.</div>
        </div></div>
    @else
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center gap-4">
                <div class="ring" style="--p: {{ $progress['percent'] }}"><span>{{ $progress['percent'] }}%</span></div>
                <div class="row g-3 flex-grow-1 text-center">
                    <div class="col-4"><div class="fs-3 fw-bold text-success">{{ $progress['done'] }}</div><div class="small text-muted">Selesai</div></div>
                    <div class="col-4"><div class="fs-3 fw-bold" style="color:var(--navy-900)">{{ $progress['total'] - $progress['done'] }}</div><div class="small text-muted">Belum</div></div>
                    <div class="col-4"><div class="fs-3 fw-bold text-danger">{{ $progress['overdue'] }}</div><div class="small text-muted">Lewat tenggat</div></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        @foreach($items as $a)
        @php
            $k = $a->kpi;
            $files = $a->submissions->pluck('file')->filter();
            $closed = $k->status !== 'active';
        @endphp
        <div class="col-12 col-xl-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <h5 class="mb-1">{{ $k->title }}</h5>
                            <div class="small text-muted">
                                <i class="bi bi-calendar-event me-1"></i>Deadline {{ $k->effective_due_date?->format('d M Y') ?? '-' }}
                                &middot; {{ $files->count() }}/{{ $k->min_files }} file
                            </div>
                        </div>
                        @if($a->completed_at)
                            <span class="badge {{ $a->isLate() ? 'text-bg-warning' : 'text-bg-success' }}">{{ $a->isLate() ? 'Terlambat' : 'Selesai' }}</span>
                        @elseif($a->isOverdue())
                            <span class="badge text-bg-danger">Lewat tenggat</span>
                        @else
                            <span class="badge text-bg-secondary">Belum</span>
                        @endif
                    </div>

                    @if($k->description)<p class="small mt-2 mb-0">{{ $k->description }}</p>@endif

                    @if($files->isNotEmpty())
                    <div class="mt-3">
                        @foreach($files as $f)
                        <div class="d-flex justify-content-between align-items-center small py-1">
                            <a href="{{ route('files.download', $f) }}" class="text-decoration-none text-truncate" style="max-width:260px">
                                <i class="bi bi-file-earmark-check text-success me-1"></i>{{ $f->name }}
                            </a>
                            @unless($closed)
                            <form method="POST" action="{{ route('my-kpis.remove', [$a, $f]) }}" onsubmit="return confirm('Hapus dokumen ini?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-link btn-sm text-danger p-0"><i class="bi bi-x-circle"></i></button>
                            </form>
                            @endunless
                        </div>
                        @endforeach
                    </div>
                    @endif

                    @if($closed)
                        <div class="alert alert-secondary py-2 small mt-3 mb-0">KPI ini sudah ditutup.</div>
                    @else
                    <form method="POST" action="{{ route('my-kpis.upload', $a) }}" enctype="multipart/form-data" class="mt-3 upload-form">
                        @csrf
                        <div class="input-group">
                            <input type="file" name="files[]" class="form-control" multiple required>
                            <button class="btn btn-primary"><i class="bi bi-upload"></i> Unggah</button>
                        </div>
                    </form>
                    @endif
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>
@endsection

@push('styles')
<style>
    .ring { --p: 0; position: relative; width: 120px; height: 120px; border-radius: 50%; display: grid; place-items: center;
            background: conic-gradient(var(--teal-500) calc(var(--p) * 1%), #e6eef4 0); }
    .ring::after { content: ""; position: absolute; inset: 11px; background: #fff; border-radius: 50%; }
    .ring span { position: relative; z-index: 1; font-weight: 800; font-size: 1.5rem; color: var(--navy-900); }
</style>
@endpush

@push('scripts')
<script>
    document.querySelectorAll('.upload-form').forEach(f => f.addEventListener('submit', () => {
        const b = f.querySelector('button');
        b.disabled = true;
        b.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Mengunggah...';
    }));
</script>
@endpush
