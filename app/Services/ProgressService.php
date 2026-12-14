<?php

// app/Services/ProgressService.php
namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Kpi;
use App\Models\KpiAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProgressService
{
    private function pct(int $done, int $total): int
    {
        return $total ? (int) round($done / $total * 100) : 0;
    }

    /** Progres satu user pada tahun ajaran tertentu. */
    public function forUser(User $user, AcademicYear $year): array
    {
        $rows = KpiAssignment::with('kpi.semester')
            ->where('user_id', $user->id)
            ->whereHas('kpi', fn ($q) => $q->where('academic_year_id', $year->id)->where('status', 'active'))
            ->get();

        $done = $rows->whereNotNull('completed_at')->count();

        return [
            'total' => $rows->count(),
            'done' => $done,
            'percent' => $this->pct($done, $rows->count()),
            'late' => $rows->filter->isLate()->count(),
            'overdue' => $rows->filter->isOverdue()->count(),
            'items' => $rows,
        ];
    }

    /** Progres per KPI (untuk admin). */
    public function byKpi(AcademicYear $year)
    {
        return Kpi::with('semester')->where('academic_year_id', $year->id)
            ->withCount([
                'assignments as total',
                'assignments as done' => fn ($q) => $q->whereNotNull('completed_at'),
            ])
            ->latest()
            ->get()
            ->each(fn ($k) => $k->percent = $this->pct($k->done, $k->total));
    }

    /** Progres per user (untuk admin / kaprodi). $unitId membatasi ke satu unit. */
    public function byUser(AcademicYear $year, ?int $unitId = null)
    {
        return DB::table('kpi_assignments as a')
            ->join('kpis as k', 'k.id', '=', 'a.kpi_id')
            ->join('users as u', 'u.id', '=', 'a.user_id')
            ->where('k.academic_year_id', $year->id)
            ->where('k.status', 'active')
            ->when($unitId, fn ($q) => $q->where('u.unit_id', $unitId))
            ->groupBy('u.id', 'u.name', 'u.unit_id')
            ->selectRaw('u.id, u.name, u.unit_id, COUNT(*) AS total, SUM(CASE WHEN a.completed_at IS NOT NULL THEN 1 ELSE 0 END) AS done')
            ->orderBy('u.name')
            ->get()
            ->map(function ($r) {
                $r->percent = $this->pct((int) $r->done, (int) $r->total);
                return $r;
            });
    }
}
