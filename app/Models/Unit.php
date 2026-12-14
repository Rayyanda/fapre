<?php
// app/Models/Unit.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    protected $fillable = ['name', 'code', 'drive_root_folder_id'];

    public function users()   { return $this->hasMany(User::class); }
    public function folders() { return $this->hasMany(Folder::class); }
    public function files()   { return $this->hasMany(StoredFile::class); }
}
