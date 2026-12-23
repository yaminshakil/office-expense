<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\RecurringExpense;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $seesOffice = $user->canManage();

        // Managers and admins see the whole office; staff sees only their own expenses.
        $mine = fn () => Expense::query()->when(! $seesOffice, fn ($q) => $q->where('user_id', $user->id));
        // Totals and charts count approved expenses only.
        $base = fn () => $mine()->approved();

        $today = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();
        $lastMonthStart = $monthStart->copy()->subMonth();
        $lastMonthEnd = $monthStart->copy()->subDay();

        $stats = [
            'today' => $base()->whereDate('expense_date', $today)->sum('amount'),
            'month' => $base()->whereBetween('expense_date', [$monthStart, $today])->sum('amount'),
            'last_month' => $base()->whereBetween('expense_date', [$lastMonthStart, $lastMonthEnd])->sum('amount'),
            'year' => $base()->whereYear('expense_date', $today->year)->sum('amount'),
        ];

        // Last 12 months trend.
        $from = $monthStart->copy()->subMonths(11);
        $monthlyRaw = $base()
            ->where('expense_date', '>=', $from)
            ->selectRaw("DATE_FORMAT(expense_date, '%Y-%m') as ym, SUM(amount) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $monthly = collect(range(0, 11))->mapWithKeys(function ($i) use ($from, $monthlyRaw) {
            $m = $from->copy()->addMonths($i);

            return [$m->localFormat('M Y') => (float) ($monthlyRaw[$m->format('Y-m')] ?? 0)];
        });

        // This month by category.
        $byCategory = $base()
            ->join('categories', 'categories.id', '=', 'expenses.category_id')
            ->whereBetween('expense_date', [$monthStart, $today])
            ->selectRaw('categories.name, SUM(expenses.amount) as total')
            ->groupBy('categories.name')
            ->orderByDesc('total')
            ->pluck('total', 'name')
            ->map(fn ($v) => (float) $v);

        // Office view: what waits for this person. Staff: their own waiting expenses.
        $pending = $mine()->pending()->when($seesOffice, fn ($q) => $q->reviewableBy($user))->selectRaw('COUNT(*) as c, COALESCE(SUM(amount), 0) as s')->first();

        return view('dashboard', [
            'stats' => $stats,
            'balance' => $seesOffice ? Fund::balance() : null,
            'monthly' => $monthly,
            'byCategory' => $byCategory,
            'recent' => $mine()->with(['category', 'user'])->latest('expense_date')->latest('id')->take(8)->get(),
            'pending' => $pending,
            'rejected' => $user->isAdmin() ? collect() : Expense::where('user_id', $user->id)->where('status', 'rejected')->latest('approved_at')->take(5)->get(),
            'budgetUsage' => $seesOffice ? Budget::usageFor($today) : collect(),
            'dueBills' => $seesOffice
                ? RecurringExpense::with('category')->where('is_active', true)
                    ->whereDate('next_due_date', '<=', $today->copy()->addDays(7))
                    ->orderBy('next_due_date')->get()
                : collect(),
        ]);
    }
}
