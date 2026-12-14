<?php

// app/Http/Controllers/RequirementController.php
namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventRequirement;
use App\Models\StoredFile;
use Illuminate\Http\Request;

class RequirementController extends Controller
{
    private function canHandle($user, EventRequirement $req): bool
    {
        return $user->can('event.manage')
            || ($user->canWrite() && $user->unit_id === $req->unit_id);
    }

    public function store(Request $request, Event $event)
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'unit_id' => 'required|exists:units,id',
            'notes' => 'nullable|string',
            'due_date' => 'nullable|date',
        ]);

        $event->requirements()->create($data);

        return back()->with('success', 'Kebutuhan dokumen ditambahkan.');
    }

    public function destroy(EventRequirement $requirement)
    {
        $requirement->delete();
        return back()->with('success', 'Kebutuhan dokumen dihapus.');
    }

    public function attach(Request $request, EventRequirement $requirement)
    {
        $user = $request->user();
        abort_unless($this->canHandle($user, $requirement), 403);

        $data = $request->validate([
            'file_ids' => 'required|array|min:1',
            'file_ids.*' => 'integer|exists:files,id',
        ]);

        // hanya file milik unit penanggung jawab
        $ids = StoredFile::whereIn('id', $data['file_ids'])
            ->where('unit_id', $requirement->unit_id)
            ->pluck('id');

        $requirement->files()->syncWithoutDetaching(
            $ids->mapWithKeys(fn ($id) => [$id => ['attached_by' => $user->id]])->all()
        );

        return back()->with('success', $ids->count() . ' file dilampirkan.');
    }

    public function detach(Request $request, EventRequirement $requirement, StoredFile $file)
    {
        abort_unless($this->canHandle($request->user(), $requirement), 403);

        $requirement->files()->detach($file->id);

        return back()->with('success', 'Lampiran dilepas.');
    }
}