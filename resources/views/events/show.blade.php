{{-- resources/views/events/show.blade.php --}}
@extends('layouts.app')
@section('title', $event->title)
@section('content')
@php $user = auth()->user(); $pct = $total ? round($done / $total * 100) : 0; @endphp

<div class="container-fluid p-3 p-lg-4">
    <a href="{{ route('events.index') }}" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Semua event</a>

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 my-3">
        <div>
            <h4 class="mb-1">{{ $event->title }}</h4>
            <div class="text-muted small">
                {{ $event->start_date?->format('d M Y') ?? '-' }} s/d {{ $event->due_date?->format('d M Y') ?? '-' }}
            </div>
            @if($event->description)<p class="mt-2 mb-0">{{ $event->description }}</p>@endif
        </div>
        @if($canManage)
        <div class="d-flex gap-2">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#reqModal">
                <i class="bi bi-plus-lg"></i> Kebutuhan Dokumen
            </button>
            <form method="POST" action="{{ route('events.destroy', $event) }}" onsubmit="return confirm('Hapus event beserta semua kebutuhan dokumennya?')">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger"><i class="bi bi-trash"></i></button>
            </form>
        </div>
        @endif
    </div>

    @include('partials.alerts')

    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-5">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="fw-semibold">Progres keseluruhan</span>
                        <span>{{ $done }}/{{ $total }} ({{ $pct }}%)</span>
                    </div>
                    <div class="progress" style="height:14px">
                        <div class="progress-bar bg-success" style="width: {{ $pct }}%"></div>
                    </div>
                    <div class="small text-muted mt-2">Kebutuhan dianggap terpenuhi jika sudah ada minimal 1 file terlampir.</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-7">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="fw-semibold mb-2">Progres per unit</div>
                    <div style="height:220px"><canvas id="unitChart"></canvas></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Kebutuhan</th>
                        <th>Unit</th>
                        <th class="d-none d-md-table-cell">Deadline</th>
                        <th>Status</th>
                        <th>Lampiran</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($requirements as $r)
                    @php
                        $canAttach = $canManage || ($user->canWrite() && $user->unit_id === $r->unit_id);
                        $isDone = $r->files->isNotEmpty();
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $r->title }}</div>
                            @if($r->notes)<div class="small text-muted">{{ $r->notes }}</div>@endif
                        </td>
                        <td><span class="badge text-bg-light border">{{ $r->unit->code }}</span></td>
                        <td class="d-none d-md-table-cell">{{ $r->due_date?->format('d M Y') ?? '-' }}</td>
                        <td>
                            <span class="badge {{ $isDone ? 'text-bg-success' : 'text-bg-warning' }}">
                                {{ $isDone ? 'Terpenuhi' : 'Belum' }}
                            </span>
                        </td>
                        <td style="min-width:200px">
                            @foreach($r->files as $f)
                                <div class="d-flex align-items-center gap-1 small mb-1">
                                    @if($user->canAccessUnit($f->unit_id))
                                        <a href="{{ route('files.download', $f) }}" class="text-decoration-none text-truncate" style="max-width:220px">
                                            <i class="bi bi-file-earmark me-1"></i>{{ $f->name }}
                                        </a>
                                    @else
                                        <span class="text-truncate"><i class="bi bi-file-earmark me-1"></i>{{ $f->name }}</span>
                                    @endif
                                    @if($canAttach)
                                    <form method="POST" action="{{ route('requirements.detach', [$r, $f]) }}" onsubmit="return confirm('Lepas lampiran ini?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-link btn-sm text-danger p-0"><i class="bi bi-x-circle"></i></button>
                                    </form>
                                    @endif
                                </div>
                            @endforeach
                            @if(! $isDone)<span class="text-muted small">-</span>@endif
                        </td>
                        <td class="text-end text-nowrap">
                            @if($canAttach)
                            <button class="btn btn-sm btn-outline-primary btn-attach"
                                    data-bs-toggle="modal" data-bs-target="#attachModal"
                                    data-action="{{ route('requirements.attach', $r) }}"
                                    data-unit="{{ $r->unit_id }}"
                                    data-title="{{ $r->title }}">
                                <i class="bi bi-paperclip"></i><span class="d-none d-md-inline"> Lampirkan</span>
                            </button>
                            @endif
                            @if($canManage)
                            <form method="POST" action="{{ route('requirements.destroy', $r) }}" class="d-inline" onsubmit="return confirm('Hapus kebutuhan ini?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada kebutuhan dokumen.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal tambah kebutuhan --}}
@if($canManage)
<div class="modal fade" id="reqModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('requirements.store', $event) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Kebutuhan Dokumen</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nama dokumen</label>
                    <input type="text" name="title" class="form-control" placeholder="mis. Dokumen Kurikulum" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Unit penanggung jawab</label>
                    <select name="unit_id" class="form-select" required>
                        <option value="">Pilih unit</option>
                        @foreach($units as $u)
                            <option value="{{ $u->id }}">{{ $u->code }} - {{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Catatan</label>
                    <textarea name="notes" rows="2" class="form-control"></textarea>
                </div>
                <div>
                    <label class="form-label">Deadline</label>
                    <input type="date" name="due_date" class="form-control">
                </div>
            </div>
            <div class="modal-footer"><button class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>
@endif

{{-- Modal lampirkan file --}}
<div class="modal fade" id="attachModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-scrollable">
        <form method="POST" id="attachForm" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Lampirkan: <span id="attachTitle"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" id="attachSearch" class="form-control mb-3" placeholder="Cari file...">
                <div id="attachList"></div>
            </div>
            <div class="modal-footer"><button class="btn btn-primary">Lampirkan</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    // Chart progres per unit
    const byUnit = @json($byUnit);
    new Chart(document.getElementById('unitChart'), {
        type: 'bar',
        data: {
            labels: Object.keys(byUnit),
            datasets: [
                { label: 'Terpenuhi', data: Object.values(byUnit).map(v => v.done), backgroundColor: '#198754' },
                { label: 'Total', data: Object.values(byUnit).map(v => v.total), backgroundColor: '#dee2e6' },
            ],
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
        },
    });

    // Modal lampirkan
    const filesByUnit = @json($filesByUnit);
    const list = document.getElementById('attachList');
    const form = document.getElementById('attachForm');
    let currentFiles = [];

    function render(filter = '') {
        const q = filter.toLowerCase();
        const items = currentFiles.filter(f => f.name.toLowerCase().includes(q));
        list.innerHTML = items.length
            ? items.map(f => `
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="file_ids[]" value="${f.id}" id="f${f.id}">
                    <label class="form-check-label" for="f${f.id}">${f.name.replace(/</g, '&lt;')}</label>
                </div>`).join('')
            : '<div class="text-muted">Tidak ada file di unit ini. Upload dulu di menu File.</div>';
    }

    document.querySelectorAll('.btn-attach').forEach(btn => {
        btn.addEventListener('click', () => {
            form.action = btn.dataset.action;
            document.getElementById('attachTitle').textContent = btn.dataset.title;
            currentFiles = filesByUnit[btn.dataset.unit] || [];
            document.getElementById('attachSearch').value = '';
            render();
        });
    });

    document.getElementById('attachSearch').addEventListener('input', e => render(e.target.value));
</script>
@endpush