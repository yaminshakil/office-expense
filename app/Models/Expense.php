<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use LogsActivity;

    public const PAYMENT_METHODS = [
        'cash' => 'Cash',
        'bank' => 'Bank',
        'bkash' => 'bKash',
        'nagad' => 'Nagad',
        'card' => 'Card',
    ];

    public const STATUSES = [
        'pending' => 'Waiting',
        'approved' => 'Approved',
        'rejected' => 'Not approved',
    ];

    protected $fillable = [
        'category_id', 'user_id', 'recurring_expense_id', 'expense_date', 'amount',
        'payment_method', 'vendor_id', 'paid_to', 'description', 'receipt_path',
        'status', 'approved_by', 'approved_at', 'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            // Forms send ids as text; budgets compare them as numbers.
            'category_id' => 'integer',
            'expense_date' => 'date',
            'amount' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (Expense $expense) {
            if ($expense->isApproved() && ($expense->wasRecentlyCreated || $expense->wasChanged('status'))) {
                \App\Support\BudgetMonitor::check($expense);
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function recurringExpense(): BelongsTo
    {
        return $this->belongsTo(RecurringExpense::class);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('expenses.status', 'approved');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('expenses.status', 'pending');
    }

    /** Expenses this user may approve or reject (same rule as User::canReview). */
    public function scopeReviewableBy(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->isAdmin() => $query,
            $user->isManager() => $query->whereHas('user', fn ($q) => $q->where('role', 'staff')),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    /** Plain-language status for people, e.g. "Waiting" instead of "pending". */
    public function getStatusLabelAttribute(): string
    {
        return __(self::STATUSES[$this->status] ?? ucfirst($this->status));
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'approved' => 'bg-emerald-50 text-emerald-700',
            'rejected' => 'bg-red-50 text-red-700',
            default => 'bg-amber-50 text-amber-700',
        };
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return __(self::PAYMENT_METHODS[$this->payment_method] ?? ucfirst($this->payment_method));
    }

    /**
     * Shared filters used by the expense list and the reports.
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('expense_date', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('expense_date', '<=', $v))
            ->when($filters['category_id'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($filters['user_id'] ?? null, fn ($q, $v) => $q->where('user_id', $v))
            ->when($filters['payment_method'] ?? null, fn ($q, $v) => $q->where('payment_method', $v))
            ->when($filters['vendor_id'] ?? null, fn ($q, $v) => $q->where('vendor_id', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('expenses.status', $v))
            ->when($filters['search'] ?? null, function ($q, $v) {
                $q->where(function ($q) use ($v) {
                    $q->where('description', 'like', "%{$v}%")
                        ->orWhere('paid_to', 'like', "%{$v}%");
                });
            });
    }

    public function activityLabel(): string
    {
        return 'Expense #'.$this->getKey().' ('.taka($this->amount).')';
    }
}
