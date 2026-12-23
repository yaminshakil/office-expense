<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Fund;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FundController extends Controller
{
    public function index(Request $request)
    {
        $query = Fund::with('user')
            ->when($request->from, fn ($q, $v) => $q->whereDate('fund_date', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('fund_date', '<=', $v));

        return view('funds.index', [
            'funds' => (clone $query)->latest('fund_date')->latest('id')->paginate(20)->withQueryString(),
            'filteredTotal' => $query->sum('amount'),
            'totalIn' => Fund::sum('amount'),
            'totalOut' => Expense::approved()->sum('amount'),
            'balance' => Fund::balance(),
        ]);
    }

    public function create()
    {
        return view('funds.form', ['fund' => new Fund(['fund_date' => now(), 'payment_method' => 'cash'])]);
    }

    public function store(Request $request)
    {
        Fund::create($this->validated($request) + ['user_id' => $request->user()->id]);

        return redirect()->route('funds.index')->with('success', __('Money In added.'));
    }

    public function edit(Fund $fund)
    {
        return view('funds.form', compact('fund'));
    }

    public function update(Request $request, Fund $fund)
    {
        $fund->update($this->validated($request));

        return redirect()->route('funds.index')->with('success', __('Money In updated.'));
    }

    public function destroy(Fund $fund)
    {
        $fund->delete();

        return redirect()->route('funds.index')->with('success', __('Money In deleted.'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'fund_date' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999'],
            'source' => ['required', 'string', 'max:150'],
            'payment_method' => ['required', Rule::in(array_keys(Expense::PAYMENT_METHODS))],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
