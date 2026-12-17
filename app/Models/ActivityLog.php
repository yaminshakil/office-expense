<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    /** Friendly names for subject types shown in the UI. */
    public const SUBJECTS = [
        Expense::class => 'Expense',
        Fund::class => 'Fund',
        Category::class => 'Category',
        Budget::class => 'Budget',
        RecurringExpense::class => 'Recurring',
        Vendor::class => 'Vendor',
        User::class => 'User',
    ];

    public const ACTIONS = ['created', 'updated', 'deleted', 'approved', 'rejected', 'login', 'logout', 'login_failed'];

    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'description', 'changes', 'ip_address'];

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function getSubjectLabelAttribute(): string
    {
        return self::SUBJECTS[$this->subject_type] ?? ($this->subject_type ? class_basename($this->subject_type) : '—');
    }

    public function getActionBadgeClassAttribute(): string
    {
        return match ($this->action) {
            'created', 'approved' => 'bg-emerald-50 text-emerald-700',
            'deleted', 'rejected', 'login_failed' => 'bg-red-50 text-red-700',
            'updated' => 'bg-sky-50 text-sky-700',
            default => 'bg-gray-100 text-gray-600',
        };
    }

    /** Record an activity for the current user/request. */
    public static function record(string $action, string $description, ?Model $subject = null, ?array $changes = null, ?int $userId = null): self
    {
        return self::create([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'changes' => $changes ?: null,
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }
}
