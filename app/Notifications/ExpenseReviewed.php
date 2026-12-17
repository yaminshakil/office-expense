<?php

namespace App\Notifications;

use App\Models\Expense;

class ExpenseReviewed extends AppNotification
{
    public function __construct(public Expense $expense)
    {
    }

    public function title(): string
    {
        return $this->expense->isApproved() ? 'Expense approved' : 'Expense rejected';
    }

    public function message(): string
    {
        $e = $this->expense;
        $text = 'Your expense of '.taka($e->amount)." for {$e->category->name} on ".$e->expense_date->format('d M Y')
            .' was '.$e->status.' by '.($e->approver?->name ?? 'admin').'.';

        return $e->isRejected() ? $text.' Reason: '.$e->rejection_reason : $text;
    }

    protected function mailLines(): array
    {
        return $this->expense->isRejected() ? ['Please edit the expense and submit it again.'] : [];
    }

    public function url(): string
    {
        return route('expenses.show', $this->expense);
    }

    public function icon(): string
    {
        return $this->expense->isApproved() ? '✅' : '❌';
    }
}
