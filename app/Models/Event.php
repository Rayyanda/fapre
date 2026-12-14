<?php

// app/Models/Event.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $fillable = ['title', 'description', 'start_date', 'due_date', 'status', 'created_by'];
    protected $casts = ['start_date' => 'date', 'due_date' => 'date'];

    public function requirements() { return $this->hasMany(EventRequirement::class); }
    public function creator()      { return $this->belongsTo(User::class, 'created_by'); }
}
