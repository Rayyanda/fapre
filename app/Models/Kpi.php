<?php

// app/Models/Kpi.php
namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Kpi extends Model
{
    protected $fillable = [
        'academic_year_id', 'semester_id', 'calendar_item_id', 'title', 'description',
        'due_type', 'due_date', 'min_files', 'drive_folder_id', 'status', 'created_by',
    ];
    protected $casts = ['due_date' => 'date'];

    public function academicYear() { return $this->belongsTo(AcademicYear::class); }
    public function semester()     { return $this->belongsTo(Semester::class); }
    public function calendarItem() { return $this->belongsTo(AcademicCalendarItem::class, 'calendar_item_id'); }
    public function targets()      { return $this->hasMany(KpiTarget::class); }
    public function assignments()  { return $this->hasMany(KpiAssignment::class); }

    // Deadline efektif: batas akhir semester, atau tanggal yang ditentukan
    public function getEffectiveDueDateAttribute(): ?Carbon
    {
        $date = $this->due_type === 'semester' ? $this->semester?->end_date : $this->due_date;

        return $date?->copy()->endOfDay();
    }
}
