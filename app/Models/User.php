<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'username',
        'password',
        'role',
        'status',
        'google_id',
        'avatar',
        'class_name',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'applicant_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(EventApproval::class, 'reviewer_id');
    }

    public function adminAccessRequest(): HasOne
    {
        return $this->hasOne(AdminAccessRequest::class);
    }

    public function isRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function dashboardRoute(): string
    {
        return match ($this->role) {
            'student' => route('student.dashboard'),
            'admin' => route('admin.dashboard'),
            'kaprodi' => route('kaprodi.dashboard'),
            default => route('home'),
        };
    }
}
