<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\RecurringExpense;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class VendorController extends Controller
{
    public function index(Request $request)
    {
        $vendors = Vendor::query()
            ->withCount(['expenses' => fn ($q) => $q->approved()])
            ->withSum(['expenses' => fn ($q) => $q->approved()], 'amount')
            ->withMax(['expenses' => fn ($q) => $q->approved()], 'expense_date')
            ->when($request->search, fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$v}%")->orWhere('phone', 'like', "%{$v}%")->orWhere('contact_person', 'like', "%{$v}%")))
            ->orderByDesc('is_active')
            ->orderByDesc('expenses_sum_amount')
            ->orderBy('name')
            ->get();

        $unlinked = Expense::approved()->whereNull('vendor_id')->whereNotNull('paid_to')
            ->selectRaw('paid_to, COUNT(*) as c, SUM(amount) as s')->groupBy('paid_to')->orderByDesc('s')->get();

        return view('vendors.index', compact('vendors', 'unlinked'));
    }

    public function create(Request $request)
    {
        return view('vendors.form', ['vendor' => new Vendor(['is_active' => true, 'name' => $request->query('name')])]);
    }

    public function store(Request $request)
    {
        $vendor = Vendor::create($this->validated($request));
        $linked = $this->linkMatchingPayees($vendor);

        return redirect()->route('vendors.show', $vendor)
            ->with('success', __('Vendor added.').($linked ? ' '.__(':count existing expense(s) linked.', ['count' => num($linked)]) : ''));
    }

    public function show(Request $request, Vendor $vendor)
    {
        $expenses = $vendor->expenses()->with(['category', 'user'])
            ->latest('expense_date')->latest('id')->paginate(20);

        $approved = $vendor->expenses()->approved();
        $stats = [
            'total' => (clone $approved)->sum('amount'),
            'count' => (clone $approved)->count(),
            'year' => (clone $approved)->whereYear('expense_date', now()->year)->sum('amount'),
            'last' => (clone $approved)->max('expense_date'),
        ];

        $byCategory = $vendor->expenses()->approved()
            ->join('categories', 'categories.id', '=', 'expenses.category_id')
            ->selectRaw('categories.name, SUM(expenses.amount) as total')
            ->groupBy('categories.name')->orderByDesc('total')->pluck('total', 'name');

        return view('vendors.show', compact('vendor', 'expenses', 'stats', 'byCategory'));
    }

    public function edit(Vendor $vendor)
    {
        return view('vendors.form', compact('vendor'));
    }

    public function update(Request $request, Vendor $vendor)
    {
        $data = $this->validated($request, $vendor);

        DB::transaction(function () use ($vendor, $data) {
            $vendor->update($data);
            // Keep the stored payee name in step with the vendor's name.
            if ($vendor->wasChanged('name')) {
                Expense::where('vendor_id', $vendor->id)->update(['paid_to' => $vendor->name]);
                RecurringExpense::where('vendor_id', $vendor->id)->update(['paid_to' => $vendor->name]);
            }
        });

        return redirect()->route('vendors.show', $vendor)->with('success', __('Vendor updated.'));
    }

    public function destroy(Vendor $vendor)
    {
        if ($vendor->expenses()->exists() || $vendor->recurringExpenses()->exists()) {
            return back()->with('error', __('This vendor is already used, so it cannot be deleted. Turn it off instead.'));
        }

        $vendor->delete();

        return redirect()->route('vendors.index')->with('success', __('Vendor deleted.'));
    }

    /** Link old free-text expenses whose payee matches this vendor's name. */
    private function linkMatchingPayees(Vendor $vendor): int
    {
        $match = fn ($q) => $q->whereNull('vendor_id')->whereRaw('LOWER(TRIM(paid_to)) = ?', [mb_strtolower($vendor->name)]);
        RecurringExpense::where($match)->update(['vendor_id' => $vendor->id, 'paid_to' => $vendor->name]);

        return Expense::where($match)->update(['vendor_id' => $vendor->id, 'paid_to' => $vendor->name]);
    }

    private function validated(Request $request, ?Vendor $vendor = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('vendors')->ignore($vendor)],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['name'] = trim($data['name']);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
