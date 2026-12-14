<?php

// app/Http/Controllers/EventController.php
namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\StoredFile;
use Illuminate\Http\Request;

class EventController extends Controller
{
    private function seesAll($user): bool
    {
        return $user->can('event.manage') || $user->can('event.review');
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $events = Event::withCount('requirements')
            ->when(! $this->seesAll($user), fn ($q) =>
                $q->whereHas('requirements', fn ($r) => $r->where('unit_id', $user->unit_id)))
            ->latest()
            ->get();

        return view('events.index', compact('events'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $event = Event::create($data + ['created_by' => $request->user()->id]);

        return redirect()->route('events.show', $event)->with('success', 'Event dibuat.');
    }

    public function show(Request $request, Event $event)
    {
        $user = $request->user();
        $seesAll = $this->seesAll($user);

        $requirements = $event->requirements()->with(['unit', 'files'])->orderBy('unit_id')->orderBy('id')->get();

        if (! $seesAll) {
            $requirements = $requirements->where('unit_id', $user->unit_id)->values();
            abort_if($requirements->isEmpty(), 403);
        }

        $isDone = fn ($r) => $r->files->isNotEmpty();
        $total = $requirements->count();
        $done = $requirements->filter($isDone)->count();

        $byUnit = $requirements->groupBy(fn ($r) => $r->unit->code)->map(fn ($g) => [
            'total' => $g->count(),
            'done' => $g->filter($isDone)->count(),
        ]);

        // Daftar file untuk modal "Lampirkan"
        $canManage = $user->can('event.manage');
        $unitIds = $canManage ? $requirements->pluck('unit_id')->unique() : collect([$user->unit_id]);

        $filesByUnit = StoredFile::whereIn('unit_id', $unitIds)
            ->orderBy('name')
            ->get(['id', 'unit_id', 'name'])
            ->groupBy('unit_id');

        $units = $canManage ? \App\Models\Unit::orderBy('name')->get() : collect();

        return view('events.show', compact(
            'event', 'requirements', 'total', 'done', 'byUnit', 'filesByUnit', 'canManage', 'units'
        ));
    }

    public function destroy(Event $event)
    {
        $event->delete();
        return redirect()->route('events.index')->with('success', 'Event dihapus.');
    }
}