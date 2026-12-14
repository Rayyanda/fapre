<?php

// app/Models/EventRequirement.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventRequirement extends Model
{
    protected $fillable = ['event_id', 'unit_id', 'title', 'notes', 'due_date'];
    protected $casts = ['due_date' => 'date'];

    public function event() { return $this->belongsTo(Event::class); }
    public function unit()  { return $this->belongsTo(Unit::class); }

    public function files()
    {
        return $this->belongsToMany(StoredFile::class, 'event_requirement_files', 'event_requirement_id', 'file_id')
            ->withPivot('attached_by')
            ->withTimestamps();
    }
}
