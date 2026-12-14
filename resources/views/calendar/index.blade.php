{{-- resources/views/calendar/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Kalender Akademik')
@section('content')
<div class="container-fluid p-3 p-lg-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="mb-0">Kalender Akademik</h4>
            <div class="text-muted small">Tahun ajaran {{ $year?->name ?? '-' }} @if($year?->is_active)<span class="badge text-bg-success">Aktif</span>@endif</div>
        </div>
        <div class="d-flex gap-2">
            <form method="GET" action="{{ route('calendar.index') }}">
                <select name="year" class="form-select" onchange="this.form.submit()">
                    @foreach($years as $y)
                        <option value="{{ $y->id }}" @selected($year && $y->id === $year->id)>{{ $y->name }}{{ $y->is_active ? ' (aktif)' : '' }}</option>
                    @endforeach
                </select>
            </form>
            @if($canManage)
            <button class="btn btn-primary text-nowrap" data-bs-toggle="modal" data-bs-target="#itemModal">
                <i class="bi bi-plus-lg"></i> Kegiatan
            </button>
            @endif
        </div>
    </div>

    @include('partials.alerts')

    @unless($year)
        <div class="alert alert-warning">Belum ada tahun ajaran. Buat dulu di menu Tahun Ajaran.</div>
    @else
    <div class="row g-3">
        <div class="col-12 col-xl-8">
            <div class="card shadow-sm"><div class="card-body"><div id="calendar"></div></div></div>
        </div>
        <div class="col-12 col-xl-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="fw-semibold mb-2">Daftar kegiatan</div>
                    @forelse($items as $i)
                        <div class="d-flex justify-content-between align-items-start py-2 border-bottom">
                            <div>
                                <span class="badge" style="background:{{ $categories[$i->category][1] ?? '#0f9d94' }}">{{ $categories[$i->category][0] ?? $i->category }}</span>
                                <div class="fw-semibold mt-1">{{ $i->title }}</div>
                                <div class="small text-muted">
                                    {{ $i->start_date->format('d M Y') }}@if($i->end_date) &ndash; {{ $i->end_date->format('d M Y') }}@endif
                                    @if($i->semester) &middot; {{ $i->semester->name }}@endif
                                </div>
                            </div>
                            @if($canManage)
                            <form method="POST" action="{{ route('calendar.destroy', $i) }}" onsubmit="return confirm('Hapus kegiatan ini?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                            @endif
                        </div>
                    @empty
                        <div class="text-muted small">Belum ada kegiatan.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
    @endunless
</div>

@if($canManage)
<div class="modal fade" id="itemModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('calendar.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Kegiatan Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Judul</label><input type="text" name="title" class="form-control" required></div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label">Kategori</label>
                        <select name="category" class="form-select" required>
                            @foreach($categories as $key => [$label])
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Semester</label>
                        <select name="semester_id" class="form-select">
                            <option value="">-</option>
                            @foreach($semesters as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label">Mulai</label><input type="date" name="start_date" class="form-control" required min="{{ $year->start_date->toDateString() }}" max="{{ $year->end_date->toDateString() }}"></div>
                    <div class="col-6"><label class="form-label">Selesai</label><input type="date" name="end_date" class="form-control" min="{{ $year->start_date->toDateString() }}" max="{{ $year->end_date->toDateString() }}"></div>
                </div>
                <div><label class="form-label">Keterangan</label><textarea name="description" rows="2" class="form-control"></textarea></div>
            </div>
            <div class="modal-footer"><button class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>
@endif

<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="dTitle"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-1"><span class="badge text-bg-secondary" id="dType"></span></div>
                <div class="text-muted small mb-2" id="dDate"></div>
                <div id="dDesc"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .fc { --fc-border-color: var(--app-border); --fc-button-bg-color: var(--teal-600); --fc-button-border-color: var(--teal-600);
          --fc-button-hover-bg-color: var(--teal-700); --fc-button-hover-border-color: var(--teal-700);
          --fc-button-active-bg-color: #09716a; --fc-button-active-border-color: #09716a;
          --fc-today-bg-color: var(--teal-50); }
    .fc .fc-toolbar-title { font-size: 1.15rem; font-weight: 700; color: var(--navy-900); }
    .fc-event { cursor: pointer; border-radius: 6px; padding: 1px 4px; }
</style>
@endpush

@push('scripts')
@if($year)
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/locales-all.global.min.js"></script>
<script>
    const mobile = window.innerWidth < 768;
    const detail = new bootstrap.Modal(document.getElementById('detailModal'));

    const cal = new FullCalendar.Calendar(document.getElementById('calendar'), {
        locale: 'id',
        initialView: mobile ? 'listMonth' : 'dayGridMonth',
        initialDate: @json(now()->between($year->start_date, $year->end_date) ? now()->toDateString() : $year->start_date->toDateString()),
        height: 'auto',
        headerToolbar: mobile
            ? { left: 'prev,next', center: 'title', right: 'listMonth,dayGridMonth' }
            : { left: 'prev,next today', center: 'title', right: 'dayGridMonth,listMonth' },
        buttonText: { today: 'Hari ini', month: 'Bulan', list: 'Daftar' },
        events: @json(route('calendar.feed', ['year' => $year->id])),
        eventClick: function (info) {
            const e = info.event;
            document.getElementById('dTitle').textContent = e.title;
            document.getElementById('dType').textContent = e.extendedProps.type || '';
            document.getElementById('dDate').textContent = e.start.toLocaleDateString('id-ID', { dateStyle: 'full' });
            document.getElementById('dDesc').textContent = e.extendedProps.description || '';
            detail.show();
        },
    });
    cal.render();
</script>
@endif
@endpush
