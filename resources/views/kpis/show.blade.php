{{-- resources/views/kpis/show.blade.php --}}
@extends('layouts.app')
@section('title', $kpi->title)
@section('content')
<div class="container-fluid p-3 p-lg-4">
    <a href="{{ route('kpis.index') }}" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Semua KPI</a>

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 my-3">
        <div>
            <h4 class="mb-1">{{ $kpi->title }}
                <span class="badge {{ $kpi->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }} ms-1">{{ $kpi->status === 'active' ? 'Aktif' : 'Ditutup' }}</span>
            </h4>
            <div class="text-muted small">
                Deadline: <b>{{ $kpi->effective_due_date?->format('d M Y') ?? '-' }}</b>
                @if($kpi->due_type === 'semester' && $kpi->semester) (akhir semester {{ $kpi->semester->name }}) @endif
                &middot; Minimal {{ $kpi->min_files }} file per peserta
            </div>
            @if($kpi->description)<p class="mt-2 mb-0">{{ $kpi->description }}</p>@endif
        </div>

        @if($canManage)
        <div class="d-flex gap-2">
            <form method="POST" action="{{ route('kpis.sync', $kpi) }}">
                @csrf
                <button class="btn btn-outline-primary"><i class="bi bi-arrow-repeat"></i> Sinkronkan peserta</button>
            </form>
            <form method="POST" action="{{ route('kpis.toggle', $kpi) }}">
                @csrf @method('PATCH')
                <button class="btn btn-outline-secondary">{{ $kpi->status === 'active' ? 'Tutup' : 'Buka kembali' }}</button>
            </form>
            <form method="POST" action="{{ route('kpis.destroy', $kpi) }}" onsubmit="return confirm('Hapus KPI ini?')">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger"><i class="bi bi-trash"></i></button>
            </form>
        </div>
        @endif
    </div>

    @include('partials.alerts')

    <div class="card shadow-sm mb-3"><div class="card-body">
        <div class="d-flex justify-content-between mb-2"><span class="fw-semibold">Pencapaian</span><span class="fw-bold">{{ $done }}/{{ $total }} ({{ $percent }}%)</span></div>
        <div class="progress" style="height:14px"><div class="progress-bar bg-success" style="width:{{ $percent }}%"></div></div>
    </div></div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Peserta</th><th class="d-none d-md-table-cell">Unit</th><th>Status</th><th>Dokumen</th><th class="d-none d-md-table-cell">Selesai pada</th></tr></thead>
                <tbody>
                @forelse($assignments as $a)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $a->user->name }}</div>
                            <div class="small text-muted">{{ str_replace('_', ' ', $a->user->getRoleNames()->first()) }}</div>
                        </td>
                        <td class="d-none d-md-table-cell">{{ $a->user->unit?->code ?? '-' }}</td>
                        <td>
                            @if($a->completed_at)
                                <span class="badge {{ $a->isLate() ? 'text-bg-warning' : 'text-bg-success' }}">{{ $a->isLate() ? 'Terlambat' : 'Selesai' }}</span>
                            @elseif($a->isOverdue())
                                <span class="badge text-bg-danger">Lewat tenggat</span>
                            @else
                                <span class="badge text-bg-secondary">Belum</span>
                            @endif
                        </td>
                        <td style="min-width:200px">
                            @php $files = $a->submissions->pluck('file')->filter(); @endphp
                            @forelse($files as $f)
                                <div class="small text-truncate" style="max-width:260px">
                                    <a href="{{ route('files.download', $f) }}" class="text-decoration-none"><i class="bi bi-file-earmark me-1"></i>{{ $f->name }}</a>
                                </div>
                            @empty
                                <span class="text-muted small">-</span>
                            @endforelse
                        </td>
                        <td class="d-none d-md-table-cell">{{ $a->completed_at?->format('d M Y H:i') ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada peserta.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
