<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use LogsActivity;

    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'email_notifications',
    ];

    /** Defaults matching the database, so new in-memory models behave the same. */
    protected $attributes = [
        'role' => 'staff',
        'is_active' => true,
        'email_notifications' => true,
    ];

    public const ROLES = ['admin' => 'Admin', 'staff' => 'Staff'];

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function expenses(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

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
            'email_notifications' => 'boolean',
        ];
    }

    public function activityIgnored(): array
    {
        return ['updated_at', 'created_at', 'password', 'remember_token', 'email_verified_at'];
    }

    public function activityLabel(): string
    {
        return 'User '.$this->email;
    }
}
