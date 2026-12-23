<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Notifications\ExpenseReviewed;
use App\Support\Notifier;
use Illuminate\Http\Request;

class ApprovalController extends Controller
{
    public function index(Request $request)
    {
        $expenses = Expense::with(['category', 'user'])
            ->pending()
            ->reviewableBy($request->user())
            ->oldest('expense_date')
            ->get();

        $recent = Expense::with(['category', 'user', 'approver'])
            ->whereIn('status', ['approved', 'rejected'])
            ->whereNotNull('approved_by')
            ->whereColumn('approved_by', '!=', 'user_id')
            ->latest('approved_at')
            ->take(10)
            ->get();

        return view('approvals.index', compact('expenses', 'recent'));
    }

    public function approve(Request $request, Expense $expense)
    {
        $this->approveOne($request, $expense);

        return back()->with('success', __('Expense approved: :amount', ['amount' => taka($expense->amount)]));
    }

    public function reject(Request $request, Expense $expense)
    {
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'max:255']]);

        $this->authorizeReview($request, $expense);
        abort_unless($expense->isPending(), 422, __('Only pending expenses can be rejected.'));

        $expense->update([
            'status' => 'rejected',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'rejection_reason' => $data['rejection_reason'],
        ]);
        $this->notifySubmitter($request, $expense);

        return back()->with('success', __('Sent back to the staff member with your reason.'));
    }

    public function bulkApprove(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $expenses = Expense::pending()->reviewableBy($request->user())->with('user')->whereIn('id', $data['ids'])->get();
        $expenses->each(fn ($e) => $this->approveOne($request, $e));

        return back()->with('success', __(':count expense(s) approved, total :amount.', ['count' => num($expenses->count()), 'amount' => taka($expenses->sum('amount'))]));
    }

    private function approveOne(Request $request, Expense $expense): void
    {
        $this->authorizeReview($request, $expense);
        abort_unless($expense->isPending(), 422, __('Only pending expenses can be approved.'));

        $expense->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);
        $this->notifySubmitter($request, $expense);
    }

    private function authorizeReview(Request $request, Expense $expense): void
    {
        abort_unless($request->user()->canReview($expense), 403, __('Only an admin can review this expense.'));
    }

    private function notifySubmitter(Request $request, Expense $expense): void
    {
        if ($expense->user_id !== $request->user()->id) {
            Notifier::send($expense->user, new ExpenseReviewed($expense->load(['category', 'approver'])));
        }
    }
}
