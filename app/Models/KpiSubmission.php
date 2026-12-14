<?php

// app/Models/KpiSubmission.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiSubmission extends Model
{
    protected $fillable = ['kpi_assignment_id', 'file_id', 'submitted_at'];
    protected $casts = ['submitted_at' => 'datetime'];

    public function assignment() { return $this->belongsTo(KpiAssignment::class, 'kpi_assignment_id'); }
    public function file()       { return $this->belongsTo(StoredFile::class, 'file_id'); }
}
