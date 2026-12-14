{{-- resources/views/users/index.blade.php --}}
@extends('layouts.app')
@section('title', 'User')
@section('content')
<div class="container-fluid p-3 p-lg-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0">User</h4>
        <div class="d-flex gap-2">
            <form method="GET" action="{{ route('users.index') }}" class="d-flex gap-2">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama/email">
                <button class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
            </form>
            <button class="btn btn-primary text-nowrap" id="btnCreate" data-bs-toggle="modal" data-bs-target="#userModal">
                <i class="bi bi-plus-lg"></i> User
            </button>
        </div>
    </div>

    @include('partials.alerts')

    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nama</th>
                        <th class="d-none d-md-table-cell">Email</th>
                        <th>Role</th>
                        <th class="d-none d-md-table-cell">Unit</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($users as $u)
                    @php $manageable = auth()->user()->canManageUser($u); @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $u->name }}</div>
                            <div class="small text-muted d-md-none">{{ $u->email }}</div>
                        </td>
                        <td class="d-none d-md-table-cell">{{ $u->email }}</td>
                        <td><span class="badge text-bg-info">{{ $u->getRoleNames()->first() ?? '-' }}</span></td>
                        <td class="d-none d-md-table-cell">{{ $u->unit?->code ?? '-' }}</td>
                        <td>
                            <span class="badge {{ $u->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            @if($manageable)
                                <button class="btn btn-sm btn-outline-primary btn-edit"
                                        data-bs-toggle="modal" data-bs-target="#userModal"
                                        data-action="{{ route('users.update', $u) }}"
                                        data-user="{{ json_encode([
                                            'name' => $u->name,
                                            'email' => $u->email,
                                            'role' => $u->getRoleNames()->first(),
                                            'unit_id' => $u->unit_id,
                                        ]) }}">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                @unless($u->is(auth()->user()))
                                <form method="POST" action="{{ route('users.toggle', $u) }}" class="d-inline"
                                      onsubmit="return confirm('{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }} user ini?')">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm {{ $u->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                        <i class="bi {{ $u->is_active ? 'bi-person-slash' : 'bi-person-check' }}"></i>
                                    </button>
                                </form>
                                @endunless
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada user.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $users->links('pagination::bootstrap-5') }}</div>
</div>

{{-- Modal tambah/edit --}}
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" id="userForm" class="modal-content">
            @csrf
            <input type="hidden" name="_method" id="methodField" value="POST" disabled>

            <div class="modal-header">
                <h5 class="modal-title" id="userModalTitle">Tambah User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nama</label>
                    <input type="text" name="name" id="fName" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" id="fEmail" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password <span class="text-muted small" id="pwHint"></span></label>
                    <input type="password" name="password" id="fPassword" class="form-control" minlength="8" autocomplete="new-password">
                </div>
                <div class="mb-3">
                    <label class="form-label">Role</label>
                    <select name="role" id="fRole" class="form-select" required>
                        @foreach($roles as $r)
                            <option value="{{ $r }}">{{ $r }}</option>
                        @endforeach
                    </select>
                </div>
                @if($isSuper)
                <div class="mb-3" id="unitWrap">
                    <label class="form-label">Unit</label>
                    <select name="unit_id" id="fUnit" class="form-select">
                        <option value="">- tanpa unit -</option>
                        @foreach($units as $u)
                            <option value="{{ $u->id }}">{{ $u->code }} - {{ $u->name }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">Wajib untuk admin_unit dan staff.</div>
                </div>
                @endif
            </div>
            <div class="modal-footer"><button class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const form = document.getElementById('userForm');
    const methodField = document.getElementById('methodField');
    const title = document.getElementById('userModalTitle');
    const pw = document.getElementById('fPassword');
    const pwHint = document.getElementById('pwHint');
    const unitSel = document.getElementById('fUnit');

    function setMode(edit, action, user = {}) {
        form.action = action;
        methodField.value = 'PUT';
        methodField.disabled = !edit;
        title.textContent = edit ? 'Edit User' : 'Tambah User';
        pw.required = !edit;
        pwHint.textContent = edit ? '(kosongkan jika tidak diubah)' : '';
        pw.value = '';
        document.getElementById('fName').value = user.name ?? '';
        document.getElementById('fEmail').value = user.email ?? '';
        document.getElementById('fRole').value = user.role ?? 'staff';
        if (unitSel) unitSel.value = user.unit_id ?? '';
    }

    document.getElementById('btnCreate').addEventListener('click', () =>
        setMode(false, @json(route('users.store'))));

    document.querySelectorAll('.btn-edit').forEach(btn =>
        btn.addEventListener('click', () =>
            setMode(true, btn.dataset.action, JSON.parse(btn.dataset.user))));
</script>
@endpush