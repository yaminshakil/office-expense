<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Default accounts (change these passwords after first login).
        $admin = User::updateOrCreate(
            ['email' => 'admin@office.test'],
            ['name' => 'Admin', 'password' => 'password', 'role' => 'admin', 'email_verified_at' => now()]
        );

        User::updateOrCreate(
            ['email' => 'manager@office.test'],
            ['name' => 'Manager', 'password' => 'password', 'role' => 'manager', 'email_verified_at' => now()]
        );

        $staff = User::updateOrCreate(
            ['email' => 'staff@office.test'],
            ['name' => 'Staff User', 'password' => 'password', 'role' => 'staff', 'email_verified_at' => now()]
        );

        $categories = [
            'Office Rent', 'Electricity Bill', 'Internet', 'Stationery',
            'Tea & Snacks', 'Transport', 'Salary', 'Maintenance', 'Miscellaneous',
        ];

        foreach ($categories as $name) {
            Category::firstOrCreate(['name' => $name]);
        }

        // Demo data only when the database is empty.
        if (Expense::exists() || Fund::exists() || ! $this->command->confirm('Add demo funds & expenses?', true)) {
            return;
        }

        $catIds = Category::pluck('id', 'name');

        for ($m = 5; $m >= 0; $m--) {
            $month = Carbon::now()->startOfMonth()->subMonths($m);

            Fund::create([
                'user_id' => $admin->id, 'fund_date' => $month->copy(), 'amount' => 150000,
                'source' => 'Owner', 'payment_method' => 'bank', 'note' => 'Monthly office fund',
            ]);

            $rows = [
                ['Office Rent', 40000, 'bank', 'Building owner', 1],
                ['Electricity Bill', rand(4000, 7000), 'bkash', 'DESCO', 10],
                ['Internet', 2500, 'bkash', 'ISP', 5],
                ['Stationery', rand(800, 3000), 'cash', 'Local shop', 8],
                ['Tea & Snacks', rand(2000, 4500), 'cash', 'Tea stall', 15],
                ['Transport', rand(1500, 5000), 'cash', 'Pathao/CNG', 20],
                ['Salary', 75000, 'bank', 'Staff salary', 28],
            ];

            foreach ($rows as [$cat, $amount, $method, $paidTo, $day]) {
                $date = $month->copy()->addDays($day - 1);
                if ($date->isFuture()) {
                    continue;
                }
                Expense::create([
                    'category_id' => $catIds[$cat], 'user_id' => rand(0, 1) ? $admin->id : $staff->id,
                    'expense_date' => $date, 'amount' => $amount, 'payment_method' => $method,
                    'paid_to' => $paidTo, 'description' => $cat.' - '.$date->format('F Y'),
                    'status' => 'approved', 'approved_by' => $admin->id, 'approved_at' => $date,
                ]);
            }
        }

        $this->call(Phase2DemoSeeder::class);
    }
}
