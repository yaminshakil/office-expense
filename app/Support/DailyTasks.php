<?php

namespace App\Support;

use App\Models\RecurringExpense;
use App\Notifications\BillsDue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class DailyTasks
{
    /**
     * Record due auto-create bills and remind admins about manual bills
     * that are due. Safe to call more than once a day.
     *
     * @return array{created:int, reminded:int}
     */
    public static function run(?Carbon $today = null): array
    {
        $today ??= Carbon::today();
        $created = RecurringExpense::generateDue($today);

        $reminded = 0;
        if (Cache::add('bills-due-digest:'.$today->toDateString(), true, $today->copy()->endOfDay())) {
            $bills = RecurringExpense::due($today)->where('auto_create', false)->orderBy('next_due_date')->get();
            if ($bills->isNotEmpty()) {
                Notifier::send(Notifier::managersAndAdmins(), new BillsDue($bills));
                $reminded = $bills->count();
            }
        }

        return ['created' => $created, 'reminded' => $reminded];
    }
}
