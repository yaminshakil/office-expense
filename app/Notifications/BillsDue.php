<?php

namespace App\Notifications;

use Illuminate\Support\Collection;

class BillsDue extends AppNotification
{
    /** @param Collection<int, \App\Models\RecurringExpense> $bills */
    public function __construct(public Collection $bills)
    {
    }

    public function title(): string
    {
        return __(':count bill(s) due', ['count' => num($this->bills->count())]);
    }

    public function message(): string
    {
        return $this->bills->map(fn ($b) => $b->title.' '.taka($b->amount).' ('.$b->next_due_date->localFormat('d M').')')->join(', ')
            .'. '.__('Total').' '.taka($this->bills->sum('amount')).'.';
    }

    public function url(): string
    {
        return route('recurring.index');
    }

    public function icon(): string
    {
        return '📅';
    }
}
