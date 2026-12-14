<?php

// app/Http/Controllers/KpiController.php
namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Kpi;
use App\Models\KpiSubmission;
use App\Models\Unit;
use App\Models\User;
use App\Services\GoogleDriveService;
use App\Services\KpiService;
use App\Services\ProgressService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class KpiController extends Controller
{
    public function __construct(private KpiService $service, private ProgressService $progress) {}

    private function seesAll(User $user): bool
    {
        return $user->can('kpi.manage') || $user->can('kpi.view.all');
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $seesAll = $this->seesAll($user);

        $id = $request->query('year');
        $year = $id ? AcademicYear::findOrFail($id) : AcademicYear::active();

        abort_unless($seesAll || $user->unit_id, 403, 'Akun Anda belum terhubung ke unit.');

        $kpis = collect();
        $users = collect();

        if ($year) {
            $kpis = $seesAll ? $this->progress->byKpi($year) : collect();
            $users = $this->progress->byUser($year, $seesAll ? null : $user->unit_id);
        }

        $total = (int) $users->sum('total');
        $done = (int) $users->sum('done');

        $canManage = $user->can('kpi.manage') && $year?->is_active;

        return view('kpis.index', [
            'year' => $year,
            'years' => AcademicYear::orderByDesc('start_date')->get(),
            'kpis' => $kpis,
            'users' => $users,
            'units' => Unit::orderBy('name')->pluck('code', 'id'),
            'total' => $total,
            'done' => $done,
            'percent' => $total ? (int) round($done / $total * 100) : 0,
            'canManage' => $canManage,
            // data form pembuatan KPI
            'roles' => $canManage ? Role::where('name', '!=', 'superadmin')->orderBy('name')->pluck('name') : collect(),
            'unitList' => $canManage ? Unit::orderBy('name')->get() : collect(),
            'userList' => $canManage ? User::with('unit')->where('is_active', true)->orderBy('name')->get() : collect(),
            'semesters' => $canManage ? $year->semesters : collect(),
            'calendarItems' => $canManage ? $year->calendarItems()->orderBy('start_date')->get() : collect(),
        ]);
    }

    public function store(Request $request)
    {
        $roleNames = Role::pluck('name')->all();

        $data = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string',
            'due_type' => 'required|in:date,semester',
            'due_date' => 'required_if:due_type,date|nullable|date',
            'semester_id' => 'required_if:due_type,semester|nullable|exists:semesters,id',
            'min_files' => 'required|integer|min:1|max:20',
            'calendar_item_id' => 'nullable|exists:academic_calendar_items,id',
            'roles' => 'nullable|array',
            'roles.*' => [Rule::in($roleNames)],
            'unit_ids' => 'nullable|array',
            'unit_ids.*' => 'exists:units,id',
            'user_ids' => 'nullable|array',
            'user_ids.*' => 'exists:users,id',
        ]);

        // Hanya simpan field yang relevan dengan tipe deadline
        if ($data['due_type'] === 'date') {
            $data['semester_id'] = null;
        } else {
            $data['due_date'] = null;
        }

        $targets = $this->buildTargets(
            $data['roles'] ?? [],
            $data['unit_ids'] ?? [],
            $data['user_ids'] ?? []
        );

        if (empty($targets)) {
            throw ValidationException::withMessages([
                'roles' => 'Pilih minimal satu peruntukan (role, unit, atau user).',
            ]);
        }

        $kpi = $this->service->create($data, $targets, $request->user());

        return redirect()->route('kpis.show', $kpi)
            ->with('success', "KPI dibuat untuk {$kpi->assignments()->count()} peserta.");
    }

    /** Role x unit membentuk irisan ("dosen di unit A"); user spesifik ditambahkan terpisah. */
    private function buildTargets(array $roles, array $units, array $users): array
    {
        $targets = [];

        if ($roles || $units) {
            foreach ($roles ?: [null] as $r) {
                foreach ($units ?: [null] as $u) {
                    $targets[] = ['role_name' => $r, 'unit_id' => $u, 'user_id' => null];
                }
            }
        }

        foreach ($users as $id) {
            $targets[] = ['role_name' => null, 'unit_id' => null, 'user_id' => $id];
        }

        return $targets;
    }

    public function show(Request $request, Kpi $kpi)
    {
        $user = $request->user();
        $seesAll = $this->seesAll($user);

        abort_unless($seesAll || ($user->can('kpi.view.unit') && $user->unit_id), 403);

        $assignments = $kpi->assignments()
            ->with(['user.unit', 'user.roles', 'submissions.file'])
            ->when(! $seesAll, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('unit_id', $user->unit_id)))
            ->get()
            ->sortBy(fn ($a) => $a->user->name);

        $total = $assignments->count();
        $done = $assignments->whereNotNull('completed_at')->count();

        return view('kpis.show', [
            'kpi' => $kpi->load('semester', 'targets'),
            'assignments' => $assignments,
            'total' => $total,
            'done' => $done,
            'percent' => $total ? (int) round($done / $total * 100) : 0,
            'canManage' => $user->can('kpi.manage'),
        ]);
    }

    public function sync(Kpi $kpi)
    {
        $added = $this->service->syncAssignments($kpi);

        return back()->with('success', $added ? "$added peserta baru ditambahkan." : 'Tidak ada peserta baru.');
    }

    public function toggle(Kpi $kpi)
    {
        $kpi->update(['status' => $kpi->status === 'active' ? 'closed' : 'active']);

        return back()->with('success', $kpi->status === 'active' ? 'KPI dibuka kembali.' : 'KPI ditutup.');
    }

    public function destroy(Kpi $kpi, GoogleDriveService $drive)
    {
        $hasFiles = KpiSubmission::whereHas('assignment', fn ($q) => $q->where('kpi_id', $kpi->id))->exists();

        if ($hasFiles) {
            return back()->with('error', 'KPI sudah memiliki dokumen terkumpul. Tutup saja, jangan dihapus.');
        }

        if ($kpi->drive_folder_id) {
            $drive->trash($kpi->drive_folder_id);
        }

        $kpi->delete();

        return redirect()->route('kpis.index')->with('success', 'KPI dihapus.');
    }
}
