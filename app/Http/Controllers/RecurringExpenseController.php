<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Expense;
use App\Models\RecurringExpense;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class RecurringExpenseController extends Controller
{
    public function index()
    {
        $items = RecurringExpense::with('category')
            ->withCount('expenses')
            ->orderByDesc('is_active')
            ->orderBy('next_due_date')
            ->get();

        // Rough monthly commitment of all active bills.
        $monthly = $items->where('is_active', true)->sum(fn ($i) => match ($i->frequency) {
            'weekly' => $i->amount * 52 / 12,
            'yearly' => $i->amount / 12,
            default => $i->amount,
        });

        return view('recurring.index', compact('items', 'monthly'));
    }

    public function create()
    {
        return view('recurring.form', [
            'item' => new RecurringExpense([
                'frequency' => 'monthly', 'payment_method' => 'cash',
                'start_date' => Carbon::today(), 'is_active' => true,
            ]),
            'categories' => Category::active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['user_id'] = $request->user()->id;
        $data['next_due_date'] = $data['start_date'];

        RecurringExpense::create($data);

        return redirect()->route('recurring.index')->with('success', __('Regular bill added.'));
    }

    public function edit(RecurringExpense $recurring)
    {
        return view('recurring.form', [
            'item' => $recurring,
            'categories' => Category::where('is_active', true)->orWhere('id', $recurring->category_id)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, RecurringExpense $recurring)
    {
        $data = $this->validated($request, $recurring);
        $data['next_due_date'] = $request->validate(['next_due_date' => ['required', 'date']])['next_due_date'];

        $recurring->update($data);

        return redirect()->route('recurring.index')->with('success', __('Regular bill updated.'));
    }

    public function destroy(RecurringExpense $recurring)
    {
        // Expenses already created stay; they just lose the link.
        $recurring->delete();

        return redirect()->route('recurring.index')->with('success', __('Regular bill deleted. Past expenses are kept.'));
    }

    /** Record the current due bill as an expense now. */
    public function pay(Request $request, RecurringExpense $recurring)
    {
        abort_unless($recurring->is_active, 422, __('This recurring expense is inactive.'));

        $expense = $recurring->generateExpense($request->user());

        return back()
            ->with('success', __(':title paid: :amount. Next due :date.', ['title' => $recurring->title, 'amount' => taka($expense->amount), 'date' => $recurring->next_due_date->localFormat('d M Y')]))
            ->with('warning', Budget::warningsFor($expense->category_id, $expense->expense_date));
    }

    /** Move to the next due date without recording an expense. */
    public function skip(RecurringExpense $recurring)
    {
        $recurring->skip();

        return back()->with('success', __(':title skipped. Next due :date.', ['title' => $recurring->title, 'date' => $recurring->next_due_date->localFormat('d M Y')]));
    }

    private function validated(Request $request, ?RecurringExpense $item = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'exists:categories,id'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999'],
            'payment_method' => ['required', Rule::in(array_keys(Expense::PAYMENT_METHODS))],
            'paid_to' => ['nullable', 'string', 'max:150'],
            'frequency' => ['required', Rule::in(array_keys(RecurringExpense::FREQUENCIES))],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['auto_create'] = $request->boolean('auto_create');
        $data['is_active'] = $request->boolean('is_active');

        return array_merge($data, \App\Models\Vendor::resolvePayee($data['paid_to'] ?? null));
    }
}
