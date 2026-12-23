<?php

namespace App\Http\Controllers;

use App\Exports\ExpensesExport;
use App\Models\Category;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        return view('reports.index', $this->buildReport($request) + [
            'categories' => Category::orderBy('name')->get(),
            'users' => User::orderBy('name')->get(),
            'vendors' => \App\Models\Vendor::orderBy('name')->get(),
        ]);
    }

    public function pdf(Request $request)
    {
        // The PDF library cannot join Bangla letters correctly, so PDFs stay in English.
        app()->setLocale('en');

        $data = $this->buildReport($request);

        return Pdf::loadView('reports.pdf', $data)
            ->setPaper('a4')
            ->download('expense-report-'.$data['filters']['from'].'-to-'.$data['filters']['to'].'.pdf');
    }

    public function excel(Request $request)
    {
        $data = $this->buildReport($request);

        return Excel::download(
            new ExpensesExport($data['expenses'], $data['total']),
            'expense-report-'.$data['filters']['from'].'-to-'.$data['filters']['to'].'.xlsx'
        );
    }

    /**
     * Gather everything a report needs for the given filters.
     * Defaults to the current month.
     */
    private function buildReport(Request $request): array
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $filters = $request->only(['category_id', 'user_id', 'payment_method', 'vendor_id']);
        $filters['from'] = $request->input('from', now()->startOfMonth()->toDateString());
        $filters['to'] = $request->input('to', now()->toDateString());

        // Reports only count approved expenses.
        $expenses = Expense::with(['category', 'user'])
            ->approved()
            ->filter($filters)
            ->orderBy('expense_date')->orderBy('id')
            ->get();

        $total = $expenses->sum('amount');

        $byCategory = $expenses->groupBy('category.name')
            ->map(fn ($g) => ['count' => $g->count(), 'total' => $g->sum('amount')])
            ->sortByDesc('total');

        $byMethod = $expenses->groupBy('payment_method_label')
            ->map(fn ($g) => ['count' => $g->count(), 'total' => $g->sum('amount')])
            ->sortByDesc('total');

        $byVendor = $expenses->groupBy(fn ($e) => $e->paid_to ?: __('(no payee)'))
            ->map(fn ($g) => ['count' => $g->count(), 'total' => $g->sum('amount')])
            ->sortByDesc('total')
            ->take(10);

        $byMonth = $expenses->groupBy(fn ($e) => $e->expense_date->format('Y-m'))
            ->map(fn ($g, $ym) => [
                'label' => \Illuminate\Support\Carbon::createFromFormat('Y-m', $ym)->localFormat('F Y'),
                'count' => $g->count(),
                'total' => $g->sum('amount'),
            ]);

        $pending = Expense::pending()->filter($filters)->selectRaw('COUNT(*) as c, COALESCE(SUM(amount), 0) as s')->first();

        $fundIn = Fund::whereBetween('fund_date', [$filters['from'], $filters['to']])->sum('amount');

        return compact('expenses', 'total', 'byCategory', 'byMethod', 'byVendor', 'byMonth', 'filters', 'fundIn', 'pending') + [
            'categoryName' => isset($filters['category_id']) && $filters['category_id'] ? Category::find($filters['category_id'])?->name : null,
            'vendorName' => ! empty($filters['vendor_id']) ? \App\Models\Vendor::find($filters['vendor_id'])?->name : null,
            'userName' => isset($filters['user_id']) && $filters['user_id'] ? User::find($filters['user_id'])?->name : null,
        ];
    }
}
