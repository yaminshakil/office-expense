<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FundController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecurringExpenseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorController;
use App\Http\Middleware\GenerateRecurringExpenses;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::post('language', LanguageController::class)->name('language');

Route::middleware(['auth', GenerateRecurringExpenses::class])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('expenses', ExpenseController::class);

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifications/{id}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    // Managers and admins
    Route::middleware('manage')->group(function () {
        Route::get('approvals', [ApprovalController::class, 'index'])->name('approvals.index');
        Route::post('approvals/bulk', [ApprovalController::class, 'bulkApprove'])->name('approvals.bulk');
        Route::post('approvals/{expense}/approve', [ApprovalController::class, 'approve'])->name('approvals.approve');
        Route::post('approvals/{expense}/reject', [ApprovalController::class, 'reject'])->name('approvals.reject');

        Route::get('budgets', [BudgetController::class, 'index'])->name('budgets.index');
        Route::get('funds', [FundController::class, 'index'])->name('funds.index');

        Route::resource('recurring', RecurringExpenseController::class)
            ->except('show')
            ->parameters(['recurring' => 'recurring']);
        Route::post('recurring/{recurring}/pay', [RecurringExpenseController::class, 'pay'])->name('recurring.pay');
        Route::post('recurring/{recurring}/skip', [RecurringExpenseController::class, 'skip'])->name('recurring.skip');

        Route::resource('vendors', VendorController::class);

        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
        Route::get('reports/excel', [ReportController::class, 'excel'])->name('reports.excel');
    });

    // Admins only
    Route::middleware('admin')->group(function () {
        Route::post('budgets', [BudgetController::class, 'store'])->name('budgets.store');
        Route::post('budgets/copy', [BudgetController::class, 'copyPrevious'])->name('budgets.copy');

        Route::resource('funds', FundController::class)->except(['index', 'show']);
        Route::resource('categories', CategoryController::class)->except('show');
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::get('activity', [ActivityLogController::class, 'index'])->name('activity.index');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__.'/auth.php';
