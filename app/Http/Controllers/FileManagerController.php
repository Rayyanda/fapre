<?php

// app/Http/Controllers/FileManagerController.php
namespace App\Http\Controllers;

use App\Models\Folder;
use App\Models\StoredFile;
use App\Models\Unit;
use App\Services\GoogleDriveService;
use Illuminate\Http\Request;

class FileManagerController extends Controller
{
    public function __construct(private GoogleDriveService $drive) {}

    public function index(Request $request, ?Folder $folder = null)
    {
        $user = $request->user();
        $canViewAll = $user->can('file.view.all');

        if ($folder) {
            $unit = $folder->unit;
        } elseif ($canViewAll) {
            $unitId = $request->query('unit') ?? Unit::min('id');

            if (! $unitId) {
                return redirect()
                    ->route($user->can('unit.manage') ? 'units.index' : 'events.index')
                    ->with('error', 'Belum ada unit. Buat unit terlebih dahulu.');
            }

            $unit = Unit::findOrFail($unitId);
        } else {
            $unit = $user->unit;
            abort_unless($unit, 403, 'Akun Anda belum terhubung ke unit.');
        }

        abort_unless($user->canAccessUnit($unit->id), 403);

        $folders = Folder::where('unit_id', $unit->id)->where('parent_id', $folder?->id)->orderBy('name')->get();
        $files   = StoredFile::with('uploader')->where('unit_id', $unit->id)->where('folder_id', $folder?->id)->whereNull('kpi_id')->latest()->get();
        $units   = $canViewAll ? Unit::orderBy('name')->get() : collect();

        return view('files.index', [
            'unit' => $unit,
            'units' => $units,
            'folder' => $folder,
            'breadcrumbs' => $folder ? $folder->breadcrumbs() : [],
            'folders' => $folders,
            'files' => $files,
        ]);
    }

    public function storeFolder(Request $request)
    {
        $user = $request->user();
        abort_unless($user->canWrite(), 403);

        $data = $request->validate([
            'name' => 'required|string|max:150',
            'unit_id' => 'required|exists:units,id',
            'parent_id' => 'nullable|exists:folders,id',
        ]);

        abort_unless($user->canAccessUnit((int) $data['unit_id']), 403);

        $unit = Unit::findOrFail($data['unit_id']);
        $parent = $data['parent_id'] ? Folder::where('unit_id', $unit->id)->findOrFail($data['parent_id']) : null;

        $driveId = $this->drive->createFolder($data['name'], $parent?->drive_folder_id ?? $unit->drive_root_folder_id);

        Folder::create([
            'unit_id' => $unit->id,
            'parent_id' => $parent?->id,
            'name' => $data['name'],
            'drive_folder_id' => $driveId,
            'created_by' => $user->id,
        ]);

        return back()->with('success', 'Folder dibuat.');
    }

    public function upload(Request $request)
    {
        $user = $request->user();
        abort_unless($user->canWrite(), 403);

        $data = $request->validate([
            'files' => 'required|array|max:10',
            'files.*' => 'file|max:51200', // 50 MB
            'unit_id' => 'required|exists:units,id',
            'folder_id' => 'nullable|exists:folders,id',
        ]);

        abort_unless($user->canAccessUnit((int) $data['unit_id']), 403);

        $unit = Unit::findOrFail($data['unit_id']);
        $folder = $data['folder_id'] ? Folder::where('unit_id', $unit->id)->findOrFail($data['folder_id']) : null;
        $parentDriveId = $folder?->drive_folder_id ?? $unit->drive_root_folder_id;

        foreach ($request->file('files') as $uploaded) {
            $res = $this->drive->upload($uploaded, $parentDriveId);

            StoredFile::create([
                'unit_id' => $unit->id,
                'folder_id' => $folder?->id,
                'name' => $res->name,
                'drive_file_id' => $res->id,
                'mime_type' => $res->mimeType,
                'size' => $res->size,
                'web_view_link' => $res->webViewLink,
                'uploaded_by' => $user->id,
            ]);
        }

        return back()->with('success', count($request->file('files')) . ' file berhasil diunggah.');
    }

    public function download(Request $request, StoredFile $file)
    {
        $user = $request->user();

        if ($file->kpi_id) {
            $allowed = $file->uploaded_by === $user->id
                || $user->can('kpi.manage')
                || $user->can('kpi.view.all')
                || ($user->can('kpi.view.unit') && $user->unit_id === $file->unit_id);
            abort_unless($allowed, 403);
        } else {
            abort_unless($user->canAccessUnit($file->unit_id), 403);
        }

        $response = $this->drive->download($file->drive_file_id);

        return response()->streamDownload(function () use ($response) {
            $body = $response->getBody();
            while (! $body->eof()) {
                echo $body->read(8192);
            }
        }, $file->name, ['Content-Type' => $file->mime_type ?: 'application/octet-stream']);
    }

    public function destroyFile(Request $request, StoredFile $file)
    {
        $user = $request->user();
        abort_unless($user->canAccessUnit($file->unit_id) && $user->canWrite(), 403);
        abort_unless($user->can('file.delete') || $file->uploaded_by === $user->id, 403);

        $this->drive->trash($file->drive_file_id); // masuk Trash Drive, bisa dipulihkan
        $file->delete();

        return back()->with('success', 'File dihapus.');
    }

    public function destroyFolder(Request $request, Folder $folder)
    {
        $user = $request->user();
        abort_unless($user->canAccessUnit($folder->unit_id), 403);
        abort_unless($user->can('folder.delete'), 403);

        if ($folder->children()->exists() || $folder->files()->exists()) {
            return back()->with('error', 'Folder tidak kosong.');
        }

        $this->drive->trash($folder->drive_folder_id);
        $folder->delete();

        return back()->with('success', 'Folder dihapus.');
    }
}
