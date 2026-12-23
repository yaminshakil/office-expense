<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements HasLocalePreference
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

    public const ROLES = ['admin' => 'Admin', 'manager' => 'Manager', 'staff' => 'Staff'];

    /** Languages the app can be shown in, each named in its own language. */
    public const LOCALES = ['en' => 'English', 'bn' => 'বাংলা'];

    /** Emails go out in the language the user chose. */
    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isManager(): bool
    {
        return $this->role === 'manager';
    }

    /** Sees the whole office: every expense, approvals, bills, vendors and reports. */
    public function canManage(): bool
    {
        return $this->isAdmin() || $this->isManager();
    }

    /** Managers approve staff expenses only; their own and other managers' go to an admin. */
    public function canReview(Expense $expense): bool
    {
        return $this->isAdmin() || ($this->isManager() && $expense->user?->role === 'staff');
    }

    /** Edit or delete: an admin always, everyone else only their own until it is approved. */
    public function canChange(Expense $expense): bool
    {
        return $this->isAdmin() || ($expense->user_id === $this->id && ! $expense->isApproved());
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
        return ['updated_at', 'created_at', 'password', 'remember_token', 'email_verified_at', 'locale'];
    }

    public function activityLabel(): string
    {
        return 'User '.$this->email;
    }
}
