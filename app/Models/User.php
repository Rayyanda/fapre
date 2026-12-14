<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }
    public function isSuperadmin(): bool
    {
        return $this->hasRole('superadmin');
    }

    public function isUnitAdmin(): bool
    {
        return $this->hasRole('admin_unit');
    }

    public function canWrite(): bool
    {
        return $this->can('file.upload');
    }

    public function canAccessUnit(int $unitId): bool
    {
        return $this->can('file.view.all') || $this->unit_id === $unitId;
    }
    public function canManageUser(User $target): bool
    {
        if ($this->can('user.manage')) {
            return true;
        }

        return $this->can('user.manage.unit')
            && $this->unit_id !== null
            && $target->unit_id === $this->unit_id
            && $target->hasRole('staff');
    }
}
