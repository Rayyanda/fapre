<?php

// app/Http/Controllers/UnitController.php
namespace App\Http\Controllers;

use App\Models\Unit;
use App\Services\GoogleDriveService;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    public function index()
    {
        $units = Unit::withCount(['users', 'files'])->orderBy('name')->get();
        return view('units.index', compact('units'));
    }

    public function store(Request $request, GoogleDriveService $drive)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'code' => 'required|string|max:30|unique:units,code',
        ]);

        // $data['drive_root_folder_id'] = $drive->createFolder($data['code'] . ' - ' . $data['name']);

        Unit::create($data);

        return back()->with('success', 'Unit dan folder Drive berhasil dibuat.');
    }
}
