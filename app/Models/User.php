<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_owner',
        'phone',
        'specialization',
        'is_active',
        'two_factor_enabled',
        'two_factor_code',
        'two_factor_expires_at',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_code',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_owner' => 'boolean',
            'two_factor_enabled' => 'boolean',
            'two_factor_expires_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin' || $this->is_owner;
    }

    public function isLeadTherapist(): bool
    {
        return $this->role === 'lead_therapist';
    }

    public function isTherapist(): bool
    {
        return $this->role === 'therapist';
    }

    public function isReceptionist(): bool
    {
        return $this->role === 'receptionist';
    }

    public function isParent(): bool
    {
        return $this->role === 'parent';
    }

    public function canAccessBilling(): bool
    {
        return in_array($this->role, ['admin', 'receptionist'], true) || $this->is_owner;
    }

    public function isOwner(): bool
    {
        return (bool) $this->is_owner;
    }

    public function children()
    {
        return $this->hasMany(Student::class, 'parent_user_id');
    }

    public function studentsEducated()
    {
        return $this->hasMany(Student::class, 'primary_educator_id');
    }

    public function therapySessions()
    {
        return $this->hasMany(TherapySession::class, 'therapist_id');
    }
}
