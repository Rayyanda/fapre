<?php

// app/Http/Controllers/AcademicYearController.php
namespace App\Http\Controllers;

use App\Models\AcademicCalendarItem;
use App\Models\AcademicYear;
use App\Models\Kpi;
use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AcademicYearController extends Controller
{
    public function index()
    {
        $years = AcademicYear::with('semesters')->orderByDesc('start_date')->get();

        return view('academic.years', compact('years'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:20|unique:academic_years,name',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
        ]);

        $year = AcademicYear::create($data);

        if (! AcademicYear::active()) {
            $year->activate();
        }

        return back()->with('success', 'Tahun ajaran dibuat.');
    }

    public function activate(AcademicYear $year)
    {
        $year->activate();

        return back()->with('success', "Tahun ajaran {$year->name} sekarang aktif.");
    }

    public function storeSemester(Request $request, AcademicYear $year)
    {
        $data = $request->validate([
            'name' => ['required', Rule::in(['Ganjil', 'Genap']),
                Rule::unique('semesters', 'name')->where('academic_year_id', $year->id)],
            'start_date' => ['required', 'date', 'after_or_equal:' . $year->start_date->toDateString()],
            'end_date' => ['required', 'date', 'after:start_date', 'before_or_equal:' . $year->end_date->toDateString()],
        ]);

        $year->semesters()->create($data);

        return back()->with('success', 'Semester ditambahkan.');
    }

    public function destroySemester(Semester $semester)
    {
        if (Kpi::where('semester_id', $semester->id)->exists()
            || AcademicCalendarItem::where('semester_id', $semester->id)->exists()) {
            return back()->with('error', 'Semester dipakai oleh KPI atau kalender, tidak bisa dihapus.');
        }

        $semester->delete();

        return back()->with('success', 'Semester dihapus.');
    }
}
