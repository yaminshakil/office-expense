<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BudgetController extends Controller
{
    public function index(Request $request)
    {
        $month = $this->month($request->input('month'));

        $budgets = Budget::whereDate('month', $month)->get()->keyBy(fn ($b) => $b->category_id ?? 'overall');

        $categories = Category::where('is_active', true)
            ->orWhereIn('id', $budgets->keys()->filter(fn ($k) => $k !== 'overall'))
            ->orderBy('name')
            ->get();

        return view('budgets.index', [
            'month' => $month,
            'budgets' => $budgets,
            'categories' => $categories,
            'usage' => Budget::usageFor($month),
            'hasPrevious' => Budget::whereDate('month', $month->copy()->subMonth())->exists(),
        ]);
    }

    /** Save the whole month's budget sheet at once. Blank or 0 removes a budget. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
            'overall' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'amounts' => ['array'],
            'amounts.*' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
        ]);

        $month = $this->month($data['month']);
        $rows = ['' => $data['overall'] ?? null] + ($data['amounts'] ?? []);
        $validCategoryIds = Category::pluck('id')->all();

        DB::transaction(function () use ($rows, $month, $validCategoryIds) {
            foreach ($rows as $categoryId => $amount) {
                $categoryId = $categoryId === '' ? null : (int) $categoryId;
                if ($categoryId !== null && ! in_array($categoryId, $validCategoryIds, true)) {
                    continue;
                }

                $query = Budget::whereDate('month', $month)->where('category_id', $categoryId);

                if ($amount === null || (float) $amount <= 0) {
                    $query->delete();
                } elseif ($existing = $query->first()) {
                    $existing->update(['amount' => $amount]);
                } else {
                    Budget::create(['month' => $month, 'category_id' => $categoryId, 'amount' => $amount]);
                }
            }
        });

        return redirect()->route('budgets.index', ['month' => $month->format('Y-m')])
            ->with('success', __('Budget saved for :month.', ['month' => $month->localFormat('F Y')]));
    }

    /** Copy last month's budgets into this month (overwrites this month). */
    public function copyPrevious(Request $request)
    {
        $month = $this->month($request->input('month'));
        $previous = Budget::whereDate('month', $month->copy()->subMonth())->get();

        if ($previous->isEmpty()) {
            return back()->with('error', __('No budget found for :month.', ['month' => $month->copy()->subMonth()->localFormat('F Y')]));
        }

        DB::transaction(function () use ($month, $previous) {
            Budget::whereDate('month', $month)->delete();
            foreach ($previous as $b) {
                Budget::create(['month' => $month, 'category_id' => $b->category_id, 'amount' => $b->amount]);
            }
        });

        return redirect()->route('budgets.index', ['month' => $month->format('Y-m')])
            ->with('success', __('Copied :count budget(s) from :month.', ['count' => num($previous->count()), 'month' => $month->copy()->subMonth()->localFormat('F Y')]));
    }

    private function month(?string $value): Carbon
    {
        try {
            return $value ? Carbon::createFromFormat('Y-m', $value)->startOfMonth() : Carbon::today()->startOfMonth();
        } catch (\Throwable) {
            return Carbon::today()->startOfMonth();
        }
    }
}
