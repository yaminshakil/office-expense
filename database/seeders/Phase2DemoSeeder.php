<?php

namespace Database\Seeders;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Expense;
use App\Models\RecurringExpense;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/** Demo budgets, recurring bills and pending approvals. */
class Phase2DemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $staff = User::where('role', 'staff')->first() ?? $admin;
        $cat = Category::pluck('id', 'name');
        $month = Carbon::today()->startOfMonth();

        if (! Budget::exists()) {
            foreach ([null => 160000] + [
                $cat['Office Rent'] => 40000, $cat['Electricity Bill'] => 6000, $cat['Internet'] => 2500,
                $cat['Stationery'] => 2000, $cat['Tea & Snacks'] => 3000, $cat['Transport'] => 3500,
                $cat['Salary'] => 75000,
            ] as $categoryId => $amount) {
                foreach ([$month->copy()->subMonth(), $month] as $m) {
                    Budget::create(['month' => $m, 'category_id' => $categoryId ?: null, 'amount' => $amount]);
                }
            }
        }

        if (! RecurringExpense::exists()) {
            $bills = [
                ['Office Rent', 'Office Rent', 40000, 'bank', 'Building owner', 1, true],
                ['Internet Bill', 'Internet', 2500, 'bkash', 'ISP', 5, false],
                ['Electricity Bill', 'Electricity Bill', 5500, 'bkash', 'DESCO', 10, false],
                ['Staff Salary', 'Salary', 75000, 'bank', 'Staff salary', 28, false],
            ];
            foreach ($bills as [$title, $category, $amount, $method, $paidTo, $day, $auto]) {
                $start = $month->copy()->subMonths(6)->day($day);
                $next = $month->copy()->day($day);
                if ($next->lt(Carbon::today()->subDays(3))) {
                    $next->addMonthNoOverflow();
                }
                RecurringExpense::create([
                    'title' => $title, 'category_id' => $cat[$category], 'user_id' => $admin->id,
                    'amount' => $amount, 'payment_method' => $method, 'paid_to' => $paidTo,
                    'frequency' => 'monthly', 'start_date' => $start, 'next_due_date' => $next,
                    'auto_create' => $auto, 'is_active' => true,
                ]);
            }
        }

        if (! Expense::pending()->exists()) {
            foreach ([['Stationery', 850, 'Printer paper & pens'], ['Transport', 420, 'CNG to client office'], ['Tea & Snacks', 600, 'Team meeting snacks']] as [$category, $amount, $desc]) {
                Expense::create([
                    'category_id' => $cat[$category], 'user_id' => $staff->id,
                    'expense_date' => Carbon::today()->subDays(rand(0, 3)), 'amount' => $amount,
                    'payment_method' => 'cash', 'description' => $desc, 'status' => 'pending',
                ]);
            }
        }
    }
}
