<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RecurringExpense extends Model
{
    use LogsActivity;

    public const FREQUENCIES = [
        'weekly' => 'Weekly',
        'monthly' => 'Monthly',
        'yearly' => 'Yearly',
    ];

    protected $fillable = [
        'title', 'category_id', 'user_id', 'amount', 'payment_method', 'vendor_id', 'paid_to',
        'frequency', 'start_date', 'end_date', 'next_due_date', 'auto_create', 'is_active', 'note',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
            'next_due_date' => 'date',
            'auto_create' => 'boolean',
            'is_active' => 'boolean',
        ];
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

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /** Active items whose due date has arrived. */
    public function scopeDue(Builder $query, ?Carbon $today = null): Builder
    {
        return $query->where('is_active', true)
            ->whereDate('next_due_date', '<=', ($today ?? Carbon::today())->toDateString());
    }

    public function getFrequencyLabelAttribute(): string
    {
        return __(self::FREQUENCIES[$this->frequency] ?? ucfirst($this->frequency));
    }

    public function isOverdue(): bool
    {
        return $this->is_active && $this->next_due_date->lt(Carbon::today());
    }

    /**
     * The due date that follows $date. Monthly/yearly items keep the
     * start date's day of month (31st becomes the last day in short months).
     */
    public function dueDateAfter(Carbon $date): Carbon
    {
        $day = $this->start_date->day;

        return match ($this->frequency) {
            'weekly' => $date->copy()->addWeek(),
            'yearly' => $this->clampDay($date->copy()->startOfMonth()->addYear()->month($this->start_date->month), $day),
            default => $this->clampDay($date->copy()->startOfMonth()->addMonth(), $day),
        };
    }

    private function clampDay(Carbon $monthStart, int $day): Carbon
    {
        return $monthStart->day(min($day, $monthStart->daysInMonth));
    }

    /**
     * Record the expense for the current due date and move to the next one.
     * Recurring bills are set up by an admin, so they are approved directly.
     */
    public function generateExpense(?User $by = null): Expense
    {
        return DB::transaction(function () use ($by) {
            $dueDate = $this->next_due_date->copy();

            $expense = Expense::create([
                'category_id' => $this->category_id,
                'user_id' => ($by ?? $this->user)->id,
                'recurring_expense_id' => $this->id,
                'expense_date' => $dueDate->toDateString(),
                'amount' => $this->amount,
                'payment_method' => $this->payment_method,
                'vendor_id' => $this->vendor_id,
                'paid_to' => $this->paid_to,
                'description' => $this->title.' ('.$dueDate->format('M Y').')',
                'status' => 'approved',
                'approved_by' => ($by ?? $this->user)->id,
                'approved_at' => now(),
            ]);

            $next = $this->dueDateAfter($dueDate);
            $this->next_due_date = $next;
            if ($this->end_date && $next->gt($this->end_date)) {
                $this->is_active = false;
            }
            $this->save();

            return $expense;
        });
    }

    /** Skip the current due date without recording an expense. */
    public function skip(): void
    {
        $this->next_due_date = $this->dueDateAfter($this->next_due_date);
        if ($this->end_date && $this->next_due_date->gt($this->end_date)) {
            $this->is_active = false;
        }
        $this->save();
    }

    /**
     * Create expenses for every auto-create item that is due (catching up
     * missed periods). Returns the number of expenses created.
     */
    public static function generateDue(?Carbon $today = null): int
    {
        $today ??= Carbon::today();
        $count = 0;

        self::due($today)->where('auto_create', true)->with('user')->each(function (self $item) use ($today, &$count) {
            // Guard against runaway loops (e.g. a weekly item years in the past).
            for ($i = 0; $i < 120 && $item->is_active && $item->next_due_date->lte($today); $i++) {
                $item->generateExpense();
                $count++;
            }
        });

        return $count;
    }

    public function activityLabel(): string
    {
        return 'Recurring "'.$this->title.'"';
    }
}
