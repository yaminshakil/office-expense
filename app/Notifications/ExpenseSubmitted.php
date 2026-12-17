<?php

namespace App\Notifications;

use App\Models\Expense;

class ExpenseSubmitted extends AppNotification
{
    public function __construct(public Expense $expense, public bool $resubmitted = false)
    {
    }

    public function title(): string
    {
        return $this->resubmitted ? 'Expense resubmitted for approval' : 'New expense needs approval';
    }

    public function message(): string
    {
        $e = $this->expense;

        return "{$e->user->name} submitted ".taka($e->amount)." for {$e->category->name}"
            .($e->paid_to ? " (paid to {$e->paid_to})" : '').' on '.$e->expense_date->format('d M Y').'.';
    }

    protected function mailLines(): array
    {
        return $this->expense->description ? ['Description: '.$this->expense->description] : [];
    }

    public function url(): string
    {
        return route('approvals.index');
    }

    public function icon(): string
    {
        return '⏳';
    }
}
