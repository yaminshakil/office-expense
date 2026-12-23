<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use App\Notifications\ExpenseSubmitted;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only(['from', 'to', 'category_id', 'user_id', 'payment_method', 'status', 'search']);

        $query = Expense::with(['category', 'user'])
            ->filter($filters)
            ->when(! $request->user()->canManage(), fn ($q) => $q->where('user_id', $request->user()->id));

        $total = (clone $query)->sum('amount');
        $expenses = $query->latest('expense_date')->latest('id')->paginate(20)->withQueryString();

        return view('expenses.index', [
            'expenses' => $expenses,
            'total' => $total,
            'filters' => $filters,
            'categories' => Category::orderBy('name')->get(),
            'users' => $request->user()->canManage() ? User::orderBy('name')->get() : collect(),
        ]);
    }

    public function create()
    {
        return view('expenses.form', [
            'expense' => new Expense(['expense_date' => now(), 'payment_method' => 'cash']),
            'categories' => Category::active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $this->validated($request);
        $data['user_id'] = $user->id;

        // Admin entries are trusted; everyone else's wait for approval.
        if ($user->isAdmin()) {
            $data += ['status' => 'approved', 'approved_by' => $user->id, 'approved_at' => now()];
        } else {
            $data['status'] = 'pending';
        }

        if ($request->hasFile('receipt')) {
            $data['receipt_path'] = $request->file('receipt')->store('receipts', 'public');
        }

        $expense = Expense::create($data);

        if ($expense->isPending()) {
            Notifier::send(Notifier::reviewers($expense, $user), new ExpenseSubmitted($expense));
        }

        return redirect()
            ->route($request->boolean('add_another') ? 'expenses.create' : 'expenses.index')
            ->with('success', $user->isAdmin() ? __('Expense saved.') : __('Saved! It will be checked soon.'))
            ->with('warning', $this->budgetWarnings($expense));
    }

    public function show(Request $request, Expense $expense)
    {
        $this->authorizeAccess($request, $expense);

        $history = \App\Models\ActivityLog::with('user')
            ->where('subject_type', Expense::class)->where('subject_id', $expense->id)
            ->latest('created_at')->latest('id')->get();

        return view('expenses.show', compact('expense', 'history'));
    }

    public function edit(Request $request, Expense $expense)
    {
        $this->authorizeChange($request, $expense);

        return view('expenses.form', [
            'expense' => $expense,
            'categories' => Category::where('is_active', true)
                ->orWhere('id', $expense->category_id)
                ->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Expense $expense)
    {
        $this->authorizeChange($request, $expense);
        $data = $this->validated($request);

        // Anyone but an admin re-submitting a pending/rejected expense sends it back for approval.
        if (! $request->user()->isAdmin()) {
            $data += ['status' => 'pending', 'rejection_reason' => null, 'approved_by' => null, 'approved_at' => null];
        }

        if ($request->hasFile('receipt') || $request->boolean('remove_receipt')) {
            if ($expense->receipt_path) {
                Storage::disk('public')->delete($expense->receipt_path);
            }
            $data['receipt_path'] = $request->hasFile('receipt')
                ? $request->file('receipt')->store('receipts', 'public')
                : null;
        }

        $wasRejected = $expense->isRejected();
        $expense->update($data);

        if ($wasRejected && $expense->isPending()) {
            Notifier::send(Notifier::reviewers($expense, $request->user()), new ExpenseSubmitted($expense, resubmitted: true));
        }

        return redirect()->route('expenses.index')
            ->with('success', $request->user()->isAdmin() ? __('Expense updated.') : __('Saved and sent for approval again.'))
            ->with('warning', $this->budgetWarnings($expense));
    }

    public function destroy(Request $request, Expense $expense)
    {
        $this->authorizeChange($request, $expense);

        if ($expense->receipt_path) {
            Storage::disk('public')->delete($expense->receipt_path);
        }
        $expense->delete();

        return redirect()->route('expenses.index')->with('success', __('Expense deleted.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'expense_date' => ['required', 'date', 'before_or_equal:today'],
            'category_id' => ['required', 'exists:categories,id'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999'],
            'payment_method' => ['required', Rule::in(array_keys(Expense::PAYMENT_METHODS))],
            'paid_to' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        return array_merge($data, \App\Models\Vendor::resolvePayee($data['paid_to'] ?? null));
    }

    /** Managers see every expense but change only their own; approved ones only an admin can change. */
    private function authorizeChange(Request $request, Expense $expense): void
    {
        $this->authorizeAccess($request, $expense);

        abort_unless($request->user()->canChange($expense), 403, $expense->isApproved()
            ? __('Approved expenses can only be changed by an admin.')
            : __('You can only change your own expenses.'));
    }

    /** Budget figures are office-wide, so only managers and admins see these alerts. */
    private function budgetWarnings(Expense $expense): array
    {
        if (! request()->user()?->canManage()) {
            return [];
        }

        return Budget::warningsFor($expense->category_id, Carbon::parse($expense->expense_date));
    }

    /** Staff can only see their own expenses; managers and admins see all. */
    private function authorizeAccess(Request $request, Expense $expense): void
    {
        abort_unless(
            $request->user()->canManage() || $expense->user_id === $request->user()->id,
            403
        );
    }
}
