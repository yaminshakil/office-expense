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
        return __('Budget exceeded: :name', ['name' => t_name($this->row['label'])]);
    }

    public function message(): string
    {
        return __(':name budget for :month is over: :spent spent of :budget (:percent%).', [
            'name' => t_name($this->row['label']),
            'month' => $this->month->localFormat('F Y'),
            'spent' => taka($this->row['spent']),
            'budget' => taka($this->row['budget']),
            'percent' => num($this->row['percent'], 0),
        ]);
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
