<?php

// app/Services/KpiService.php
namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Kpi;
use App\Models\KpiAssignment;
use App\Models\KpiSubmission;
use App\Models\StoredFile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KpiService
{
    public function __construct(private GoogleDriveService $drive) {}

    /**
     * @param array $data    title, description, due_type, due_date, semester_id, calendar_item_id, min_files
     * @param array $targets [['role_name'=>..., 'unit_id'=>..., 'user_id'=>...], ...]
     */
    public function create(array $data, array $targets, User $creator): Kpi
    {
        $year = AcademicYear::active();

        if (! $year) {
            throw ValidationException::withMessages(['title' => 'Belum ada tahun ajaran aktif.']);
        }

        if (($data['due_type'] ?? 'date') === 'semester'
            && ! $year->semesters()->whereKey($data['semester_id'] ?? 0)->exists()) {
            throw ValidationException::withMessages(['semester_id' => 'Semester tidak sesuai tahun ajaran aktif.']);
        }

        if (! $year->drive_folder_id) {
            $year->update(['drive_folder_id' => $this->drive->createFolder($year->name)]);
        }

        $folderId = $this->drive->createFolder($data['title'], $year->drive_folder_id);

        try {
            return DB::transaction(function () use ($data, $targets, $creator, $year, $folderId) {
                $kpi = Kpi::create(Arr::only($data, [
                    'semester_id', 'calendar_item_id', 'title', 'description', 'due_type', 'due_date', 'min_files',
                ]) + [
                    'academic_year_id' => $year->id,
                    'drive_folder_id' => $folderId,
                    'created_by' => $creator->id,
                ]);

                foreach ($targets as $t) {
                    $kpi->targets()->create(Arr::only($t, ['role_name', 'unit_id', 'user_id']));
                }

                $this->syncAssignments($kpi);

                return $kpi;
            });
        } catch (\Throwable $e) {
            $this->drive->trash($folderId); // jangan tinggalkan folder yatim di Drive
            throw $e;
        }
    }

    public function resolveUserIds(Kpi $kpi): Collection
    {
        $ids = collect();

        foreach ($kpi->targets as $t) {
            if ($t->user_id) {
                $ids->push($t->user_id);
                continue;
            }

            if (! $t->role_name && ! $t->unit_id) {
                continue; // pemilih kosong diabaikan, supaya tidak menarik semua user
            }

            $q = User::where('is_active', true);
            if ($t->role_name) $q->role($t->role_name);
            if ($t->unit_id)   $q->where('unit_id', $t->unit_id);

            $ids = $ids->merge($q->pluck('id'));
        }

        return $ids->unique()->values();
    }

    /** Hanya menambah peserta baru, tidak pernah menghapus yang sudah ada. */
    public function syncAssignments(Kpi $kpi): int
    {
        $kpi->load('targets');

        $new = $this->resolveUserIds($kpi)->diff($kpi->assignments()->pluck('user_id'));

        foreach ($new as $userId) {
            $kpi->assignments()->create(['user_id' => $userId]);
        }

        return $new->count();
    }

    public function submit(KpiAssignment $assignment, UploadedFile $file, User $user): StoredFile
    {
        abort_unless($assignment->user_id === $user->id, 403);
        abort_if($assignment->kpi->status !== 'active', 422, 'KPI ini sudah ditutup.');
        abort_unless($user->unit_id, 422, 'Akun Anda belum terhubung ke unit.');

        $res = $this->drive->upload($file, $assignment->kpi->drive_folder_id);

        $stored = StoredFile::create([
            'unit_id' => $user->unit_id,
            'folder_id' => null,
            'kpi_id' => $assignment->kpi_id,
            'name' => $res->name,
            'drive_file_id' => $res->id,
            'mime_type' => $res->mimeType,
            'size' => $res->size,
            'web_view_link' => $res->webViewLink,
            'uploaded_by' => $user->id,
        ]);

        KpiSubmission::create([
            'kpi_assignment_id' => $assignment->id,
            'file_id' => $stored->id,
        ]);

        $assignment->refreshCompletion();

        return $stored;
    }
}
