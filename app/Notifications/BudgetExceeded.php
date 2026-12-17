<?php

namespace App\Notifications;

use Illuminate\Support\Carbon;

class BudgetExceeded extends AppNotification
{
    /** @param array{label:string,budget:float,spent:float,percent:float} $row */
    public function __construct(public array $row, public Carbon $month)
    {
    }

    public function title(): string
    {
        return 'Budget exceeded: '.$this->row['label'];
    }

    public function message(): string
    {
        return sprintf(
            '%s budget for %s is over: %s spent of %s (%s%%).',
            $this->row['label'],
            $this->month->format('F Y'),
            taka($this->row['spent']),
            taka($this->row['budget']),
            number_format($this->row['percent'], 0)
        );
    }

    public function url(): string
    {
        return route('budgets.index', ['month' => $this->month->format('Y-m')]);
    }

    public function icon(): string
    {
        return '⚠️';
    }
}
