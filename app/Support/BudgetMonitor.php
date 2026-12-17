<?php

namespace App\Support;

use App\Models\Budget;
use App\Models\Expense;
use App\Notifications\BudgetExceeded;
use Illuminate\Support\Carbon;

class BudgetMonitor
{
    /**
     * Called when an expense becomes approved: tell admins about any budget
     * that this expense pushed over 100% (only on the crossing, not every time).
     */
    public static function check(Expense $expense): void
    {
        $month = Carbon::parse($expense->expense_date)->startOfMonth();
        $amount = (float) $expense->amount;

        $crossed = Budget::usageFor($month)->filter(fn ($row) => ($row['category_id'] === null || $row['category_id'] === $expense->category_id)
            && $row['spent'] > $row['budget']
            && $row['spent'] - $amount <= $row['budget']);

        foreach ($crossed as $row) {
            Notifier::send(Notifier::admins(), new BudgetExceeded($row, $month));
        }
    }
}
