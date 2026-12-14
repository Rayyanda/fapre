<?php

// app/Http/Controllers/MyKpiController.php
namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\KpiAssignment;
use App\Models\StoredFile;
use App\Services\GoogleDriveService;
use App\Services\KpiService;
use App\Services\ProgressService;
use Illuminate\Http\Request;

class MyKpiController extends Controller
{
    public function index(Request $request, ProgressService $progress)
    {
        $user = $request->user();
        $year = AcademicYear::active();

        $data = $year ? $progress->forUser($user, $year) : null;

        $items = $data
            ? $data['items']->load('submissions.file')->sortBy(fn ($a) => [
                $a->completed_at ? 1 : 0,
                $a->kpi->effective_due_date?->timestamp ?? PHP_INT_MAX,
            ])->values()
            : collect();

        return view('my-kpis.index', [
            'year' => $year,
            'progress' => $data,
            'items' => $items,
        ]);
    }

    public function upload(Request $request, KpiAssignment $assignment, KpiService $service)
    {
        $user = $request->user();
        abort_unless($assignment->user_id === $user->id, 403);

        $request->validate([
            'files' => 'required|array|max:10',
            'files.*' => 'file|max:51200', // 50 MB
        ]);

        $assignment->load('kpi');

        foreach ($request->file('files') as $file) {
            $service->submit($assignment, $file, $user);
        }

        return back()->with('success', 'Dokumen berhasil diunggah.');
    }

    public function removeFile(Request $request, KpiAssignment $assignment, StoredFile $file, GoogleDriveService $drive)
    {
        abort_unless($assignment->user_id === $request->user()->id, 403);

        $assignment->load('kpi');
        abort_if($assignment->kpi->status !== 'active', 422, 'KPI ini sudah ditutup.');

        $submission = $assignment->submissions()->where('file_id', $file->id)->firstOrFail();

        $drive->trash($file->drive_file_id);
        $file->delete();
        $submission->delete();
        $assignment->refreshCompletion();

        return back()->with('success', 'Dokumen dihapus.');
    }
}
