<?php

// app/Models/StoredFile.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StoredFile extends Model
{
    use SoftDeletes;

    protected $table = 'files';
    protected $fillable = [
        'unit_id', 'folder_id', 'name', 'drive_file_id', 'kpi_id',
        'mime_type', 'size', 'web_view_link', 'uploaded_by',
    ];

    public function unit()     { return $this->belongsTo(Unit::class); }
    public function folder()   { return $this->belongsTo(Folder::class); }
    public function uploader() { return $this->belongsTo(User::class, 'uploaded_by'); }

    protected static function booted(): void
    {
        static::deleted(function (StoredFile $file) {
            \App\Models\KpiAssignment::whereHas('submissions', fn ($q) => $q->where('file_id', $file->id))
                ->get()
                ->each->refreshCompletion();
        });
    }
}
