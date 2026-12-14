<?php

// app/Models/KpiTarget.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiTarget extends Model
{
    protected $fillable = ['kpi_id', 'role_name', 'unit_id', 'user_id'];

    public function kpi()  { return $this->belongsTo(Kpi::class); }
    public function unit() { return $this->belongsTo(Unit::class); }
    public function user() { return $this->belongsTo(User::class); }
}
