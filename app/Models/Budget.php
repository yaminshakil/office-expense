<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class Budget extends Model
{
    use LogsActivity;

    /** Usage percentage at which a budget turns into a warning. */
    public const WARNING_PERCENT = 80;

    protected $fillable = ['month', 'category_id', 'amount'];

    protected function casts(): array
    {
        return [
            'month' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Budget vs approved spending for every budget set in the given month.
     * The overall budget (category_id null) comes first.
     *
     * @return Collection<int, array{category_id:?int,label:string,budget:float,spent:float,percent:float,level:string}>
     */
    public static function usageFor(Carbon $month): Collection
    {
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();

        $budgets = self::with('category')->whereDate('month', $start)->get();
        if ($budgets->isEmpty()) {
            return collect();
        }

        $spentByCategory = Expense::approved()
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('category_id, SUM(amount) as total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id')
            ->map(fn ($v) => (float) $v);

        return $budgets
            ->map(function (Budget $b) use ($spentByCategory) {
                $spent = $b->category_id ? ($spentByCategory[$b->category_id] ?? 0) : $spentByCategory->sum();

                return self::row($b->category_id, $b->category?->name ?? 'Overall (all categories)', (float) $b->amount, $spent);
            })
            ->sortBy(fn ($r) => [$r['category_id'] === null ? 0 : 1, -$r['percent']])
            ->values();
    }

    /**
     * Would spending this much more in the category/month go over a budget?
     * Returns human-readable warnings (empty when everything is fine).
     */
    public static function warningsFor(int $categoryId, Carbon $date): array
    {
        return self::usageFor($date)
            ->filter(fn ($r) => ($r['category_id'] === null || $r['category_id'] === $categoryId) && $r['level'] !== 'ok')
            ->map(fn ($r) => __(':name budget for :month: :spent of :budget used (:percent%).', [
                'name' => t_name($r['label']),
                'month' => $date->localFormat('F Y'),
                'spent' => taka($r['spent']),
                'budget' => taka($r['budget']),
                'percent' => num($r['percent'], 0),
            ]))
            ->values()
            ->all();
    }

    private static function row(?int $categoryId, string $label, float $budget, float $spent): array
    {
        $percent = $budget > 0 ? $spent / $budget * 100 : 0;

        return [
            'category_id' => $categoryId,
            'label' => $label,
            'budget' => $budget,
            'spent' => $spent,
            'remaining' => $budget - $spent,
            'percent' => $percent,
            'level' => $percent > 100 ? 'over' : ($percent >= self::WARNING_PERCENT ? 'warning' : 'ok'),
        ];
    }

    public function activityLabel(): string
    {
        return 'Budget '.($this->month?->format('M Y')).' ('.taka($this->amount).')';
    }
}
