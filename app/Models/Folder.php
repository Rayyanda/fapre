<?php

// app/Models/Folder.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Folder extends Model
{
    protected $fillable = ['unit_id', 'parent_id', 'name', 'drive_folder_id', 'created_by'];

    public function unit()     { return $this->belongsTo(Unit::class); }
    public function parent()   { return $this->belongsTo(Folder::class, 'parent_id'); }
    public function children() { return $this->hasMany(Folder::class, 'parent_id'); }
    public function files()    { return $this->hasMany(StoredFile::class); }

    public function breadcrumbs(): array
    {
        $trail = [];
        $node = $this;
        while ($node) {
            array_unshift($trail, $node);
            $node = $node->parent;
        }
        return $trail;
    }
}
