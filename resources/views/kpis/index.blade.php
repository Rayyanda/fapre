{{-- resources/views/kpis/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Pantau KPI')
@section('content')
<div class="container-fluid p-3 p-lg-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="mb-0">KPI Pengumpulan Dokumen</h4>
            <div class="text-muted small">Tahun ajaran {{ $year?->name ?? '-' }} @if($year?->is_active)<span class="badge text-bg-success">Aktif</span>@endif</div>
        </div>
        <div class="d-flex gap-2">
            <form method="GET" action="{{ route('kpis.index') }}">
                <select name="year" class="form-select" onchange="this.form.submit()">
                    @foreach($years as $y)
                        <option value="{{ $y->id }}" @selected($year && $y->id === $year->id)>{{ $y->name }}{{ $y->is_active ? ' (aktif)' : '' }}</option>
                    @endforeach
                </select>
            </form>
            @if($canManage)
            <button class="btn btn-primary text-nowrap" data-bs-toggle="modal" data-bs-target="#kpiModal">
                <i class="bi bi-plus-lg"></i> KPI
            </button>
            @endif
        </div>
    </div>

    @include('partials.alerts')

    @unless($year)
        <div class="alert alert-warning">Belum ada tahun ajaran. Buat dulu di menu Tahun Ajaran.</div>
    @else
    <div class="row g-3 mb-3">
        <div class="col-12 col-md-6">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="d-flex justify-content-between mb-2"><span class="fw-semibold">Pencapaian keseluruhan</span><span class="fw-bold">{{ $percent }}%</span></div>
                <div class="progress" style="height:14px"><div class="progress-bar bg-success" style="width:{{ $percent }}%"></div></div>
                <div class="small text-muted mt-2">{{ $done }} dari {{ $total }} dokumen wajib sudah terpenuhi.</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Jumlah KPI</div>
                <div class="fs-2 fw-bold" style="color:var(--navy-900)">{{ $kpis->count() }}</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Peserta</div>
                <div class="fs-2 fw-bold" style="color:var(--navy-900)">{{ $users->count() }}</div>
            </div></div>
        </div>
    </div>

    @if($kpis->isNotEmpty())
    <div class="card shadow-sm mb-3">
        <div class="card-body pb-0"><div class="fw-semibold">Progres per KPI</div></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>KPI</th><th class="d-none d-md-table-cell">Deadline</th><th class="d-none d-md-table-cell">Peserta</th><th style="min-width:180px">Progres</th><th>Status</th></tr></thead>
                <tbody>
                @foreach($kpis as $k)
                    <tr>
                        <td><a href="{{ route('kpis.show', $k) }}" class="fw-semibold text-decoration-none">{{ $k->title }}</a></td>
                        <td class="d-none d-md-table-cell">{{ $k->effective_due_date?->format('d M Y') ?? '-' }}</td>
                        <td class="d-none d-md-table-cell">{{ $k->done }}/{{ $k->total }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height:8px"><div class="progress-bar bg-success" style="width:{{ $k->percent }}%"></div></div>
                                <span class="small fw-semibold">{{ $k->percent }}%</span>
                            </div>
                        </td>
                        <td><span class="badge {{ $k->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $k->status === 'active' ? 'Aktif' : 'Ditutup' }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body pb-0"><div class="fw-semibold">Progres per user</div></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Nama</th><th class="d-none d-md-table-cell">Unit</th><th>Terpenuhi</th><th style="min-width:180px">Progres</th></tr></thead>
                <tbody>
                @forelse($users as $u)
                    <tr>
                        <td class="fw-semibold">{{ $u->name }}</td>
                        <td class="d-none d-md-table-cell">{{ $units[$u->unit_id] ?? '-' }}</td>
                        <td>{{ $u->done }}/{{ $u->total }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height:8px"><div class="progress-bar bg-success" style="width:{{ $u->percent }}%"></div></div>
                                <span class="small fw-semibold">{{ $u->percent }}%</span>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada data.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endunless
</div>

@if($canManage)
<div class="modal fade" id="kpiModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="POST" action="{{ route('kpis.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">KPI Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Judul pencapaian</label>
                    <input type="text" name="title" class="form-control" placeholder="mis. Pengumpulan RPS Semester Ganjil" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Keterangan</label>
                    <textarea name="description" rows="2" class="form-control"></textarea>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label">Deadline</label>
                        <div class="mb-2">
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="due_type" id="dueSem" value="semester" checked>
                                <label class="form-check-label" for="dueSem">Akhir semester</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="due_type" id="dueDate" value="date">
                                <label class="form-check-label" for="dueDate">Tanggal tertentu</label>
                            </div>
                        </div>
                        <div id="wrapSem">
                            <select name="semester_id" class="form-select">
                                @foreach($semesters as $s)
                                    <option value="{{ $s->id }}">{{ $s->name }} (s/d {{ $s->end_date->format('d M Y') }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div id="wrapDate" class="d-none">
                            <input type="date" name="due_date" class="form-control">
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label">Minimal file</label>
                        <input type="number" name="min_files" class="form-control" value="1" min="1" max="20" required>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label">Kegiatan kalender</label>
                        <select name="calendar_item_id" class="form-select">
                            <option value="">-</option>
                            @foreach($calendarItems as $c)<option value="{{ $c->id }}">{{ \Illuminate\Support\Str::limit($c->title, 30) }}</option>@endforeach
                        </select>
                    </div>
                </div>

                <hr>
                <div class="fw-semibold mb-1">Peruntukan (siapa yang wajib mengisi)</div>
                <div class="small text-muted mb-3">Role dan unit digabung sebagai irisan (mis. role dosen + unit A = dosen di unit A). Kosongkan salah satu untuk mencakup semua.</div>

                <div class="mb-3">
                    <label class="form-label">Role</label>
                    <div>
                        @foreach($roles as $r)
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="roles[]" value="{{ $r }}" id="role_{{ $r }}">
                            <label class="form-check-label" for="role_{{ $r }}">{{ str_replace('_', ' ', $r) }}</label>
                        </div>
                        @endforeach
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label">Unit</label>
                        <select name="unit_ids[]" class="form-select" multiple size="6">
                            @foreach($unitList as $u)<option value="{{ $u->id }}">{{ $u->code }} - {{ $u->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">User tertentu</label>
                        <select name="user_ids[]" class="form-select" multiple size="6">
                            @foreach($userList as $u)<option value="{{ $u->id }}">{{ $u->name }}{{ $u->unit ? ' (' . $u->unit->code . ')' : '' }}</option>@endforeach
                        </select>
                    </div>
                </div>
                <div class="form-text">Tahan Ctrl / Cmd untuk memilih lebih dari satu.</div>
            </div>
            <div class="modal-footer"><button class="btn btn-primary">Buat KPI</button></div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    const radios = document.querySelectorAll('input[name="due_type"]');
    const wrapSem = document.getElementById('wrapSem');
    const wrapDate = document.getElementById('wrapDate');

    function toggleDue() {
        const isDate = document.getElementById('dueDate')?.checked;
        wrapSem?.classList.toggle('d-none', isDate);
        wrapDate?.classList.toggle('d-none', !isDate);
    }

    radios.forEach(r => r.addEventListener('change', toggleDue));
    toggleDue();
</script>
@endpush
