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
        return $this->expense->isApproved() ? __('Expense approved') : __('Expense rejected');
    }

    public function message(): string
    {
        $e = $this->expense;
        $text = __(
            $e->isApproved()
                ? 'Your expense of :amount for :category on :date was approved by :name.'
                : 'Your expense of :amount for :category on :date was rejected by :name.',
            [
                'amount' => taka($e->amount),
                'category' => t_name($e->category->name),
                'date' => $e->expense_date->localFormat('d M Y'),
                'name' => $e->approver?->name ?? __('admin'),
            ]
        );

        return $e->isRejected() ? $text.' '.__('Reason').': '.$e->rejection_reason : $text;
    }

    protected function mailLines(): array
    {
        return $this->expense->isRejected() ? [__('Please edit the expense and submit it again.')] : [];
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
