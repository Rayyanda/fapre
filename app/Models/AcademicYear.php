<?php

// app/Models/AcademicYear.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AcademicYear extends Model
{
    protected $fillable = ['name', 'start_date', 'end_date', 'is_active', 'drive_folder_id'];
    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'is_active' => 'boolean'];

    public function semesters()     { return $this->hasMany(Semester::class); }
    public function calendarItems() { return $this->hasMany(AcademicCalendarItem::class); }
    public function kpis()          { return $this->hasMany(Kpi::class); }

    public static function active(): ?self
    {
        return static::where('is_active', true)->first();
    }

    public function activate(): void
    {
        DB::transaction(function () {
            static::where('is_active', true)->update(['is_active' => false]);
            $this->update(['is_active' => true]);
        });
    }
}
