<?php

// app/Models/KpiAssignment.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiAssignment extends Model
{
    protected $fillable = ['kpi_id', 'user_id', 'completed_at'];
    protected $casts = ['completed_at' => 'datetime'];

    public function kpi()         { return $this->belongsTo(Kpi::class); }
    public function user()        { return $this->belongsTo(User::class); }
    public function submissions() { return $this->hasMany(KpiSubmission::class); }

    // Hitung ulang status selesai (file yang sudah dihapus tidak dihitung)
    public function refreshCompletion(): void
    {
        $count = $this->submissions()->whereHas('file')->count();
        $reached = $count >= $this->kpi->min_files;

        $this->completed_at = $reached ? ($this->completed_at ?? now()) : null;
        $this->save();
    }

    public function isLate(): bool
    {
        $due = $this->kpi->effective_due_date;

        return $due && $this->completed_at && $this->completed_at->gt($due);
    }

    public function isOverdue(): bool
    {
        $due = $this->kpi->effective_due_date;

        return $due && ! $this->completed_at && $due->isPast();
    }
}
