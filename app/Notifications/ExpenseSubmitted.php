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
        return $this->resubmitted ? __('Expense resubmitted for approval') : __('New expense needs approval');
    }

    public function message(): string
    {
        $e = $this->expense;

        return __(
            $e->paid_to
                ? ':name submitted :amount for :category (paid to :payee) on :date.'
                : ':name submitted :amount for :category on :date.',
            [
                'name' => $e->user->name,
                'amount' => taka($e->amount),
                'category' => t_name($e->category->name),
                'payee' => $e->paid_to,
                'date' => $e->expense_date->localFormat('d M Y'),
            ]
        );
    }

    protected function mailLines(): array
    {
        return $this->expense->description ? [__('Description').': '.$this->expense->description] : [];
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
