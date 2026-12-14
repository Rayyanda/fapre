<?php

// app/Http/Controllers/CalendarController.php
namespace App\Http\Controllers;

use App\Models\AcademicCalendarItem;
use App\Models\AcademicYear;
use App\Models\Kpi;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CalendarController extends Controller
{
    public const CATEGORIES = [
        'perkuliahan'  => ['Perkuliahan', '#0f9d94'],
        'ujian'        => ['Ujian', '#6366f1'],
        'libur'        => ['Libur', '#94a3b8'],
        'akreditasi'   => ['Akreditasi', '#f59e0b'],
        'administrasi' => ['Administrasi', '#0ea5e9'],
        'kegiatan'     => ['Kegiatan', '#10304d'],
    ];

    private function year(Request $request): ?AcademicYear
    {
        $id = $request->query('year');

        return $id ? AcademicYear::find($id) : AcademicYear::active();
    }

    public function index(Request $request)
    {
        $year = $this->year($request);

        return view('calendar.index', [
            'year' => $year,
            'years' => AcademicYear::orderByDesc('start_date')->get(),
            'items' => $year ? $year->calendarItems()->with('semester')->orderBy('start_date')->get() : collect(),
            'semesters' => $year ? $year->semesters : collect(),
            'categories' => self::CATEGORIES,
            'canManage' => $request->user()->can('academic.manage') && $year?->is_active,
        ]);
    }

    public function feed(Request $request)
    {
        $user = $request->user();
        $year = $this->year($request);
        $events = [];

        if ($year) {
            foreach ($year->calendarItems as $i) {
                $events[] = [
                    'id' => 'c' . $i->id,
                    'title' => $i->title,
                    'start' => $i->start_date->toDateString(),
                    'end' => $i->end_date?->copy()->addDay()->toDateString(), // end FullCalendar bersifat eksklusif
                    'allDay' => true,
                    'color' => self::CATEGORIES[$i->category][1] ?? '#0f9d94',
                    'extendedProps' => [
                        'type' => self::CATEGORIES[$i->category][0] ?? 'Kegiatan',
                        'description' => $i->description,
                    ],
                ];
            }

            $seesAll = $user->can('kpi.manage') || $user->can('kpi.view.all');

            $kpis = Kpi::with('semester')
                ->where('academic_year_id', $year->id)
                ->where('status', 'active')
                ->when(! $seesAll, fn ($q) => $q->whereHas('assignments', fn ($a) => $a->where('user_id', $user->id)))
                ->get();

            foreach ($kpis as $k) {
                $due = $k->effective_due_date;
                if (! $due) continue;

                $events[] = [
                    'id' => 'k' . $k->id,
                    'title' => 'Deadline: ' . $k->title,
                    'start' => $due->toDateString(),
                    'allDay' => true,
                    'color' => '#e5484d',
                    'extendedProps' => ['type' => 'Deadline KPI', 'description' => $k->description],
                ];
            }
        }

        return response()->json($events);
    }

    public function store(Request $request)
    {
        $year = AcademicYear::active();

        if (! $year) {
            return back()->with('error', 'Belum ada tahun ajaran aktif.');
        }

        $min = $year->start_date->toDateString();
        $max = $year->end_date->toDateString();

        $data = $request->validate([
            'title' => 'required|string|max:200',
            'category' => ['required', Rule::in(array_keys(self::CATEGORIES))],
            'semester_id' => ['nullable', Rule::exists('semesters', 'id')->where('academic_year_id', $year->id)],
            'start_date' => ['required', 'date', "after_or_equal:$min", "before_or_equal:$max"],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date', "before_or_equal:$max"],
            'description' => 'nullable|string',
        ]);

        $year->calendarItems()->create($data + ['created_by' => $request->user()->id]);

        return back()->with('success', 'Kegiatan ditambahkan.');
    }

    public function destroy(AcademicCalendarItem $item)
    {
        if (! $item->academicYear->is_active) {
            return back()->with('error', 'Hanya kegiatan tahun ajaran aktif yang bisa dihapus.');
        }

        $item->delete();

        return back()->with('success', 'Kegiatan dihapus.');
    }
}
