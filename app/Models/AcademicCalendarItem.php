<?php

// app/Models/AcademicCalendarItem.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicCalendarItem extends Model
{
    protected $fillable = [
        'academic_year_id', 'semester_id', 'title', 'category',
        'start_date', 'end_date', 'description', 'created_by',
    ];
    protected $casts = ['start_date' => 'date', 'end_date' => 'date'];

    public function academicYear() { return $this->belongsTo(AcademicYear::class); }
    public function semester()     { return $this->belongsTo(Semester::class); }
    public function kpis()         { return $this->hasMany(Kpi::class, 'calendar_item_id'); }
}
