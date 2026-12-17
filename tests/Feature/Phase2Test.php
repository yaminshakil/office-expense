<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\RecurringExpense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class Phase2Test extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staff;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->staff = User::factory()->create(['role' => 'staff']);
        $this->category = Category::create(['name' => 'Stationery']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function post_expense(User $user, float $amount = 100, ?string $date = null)
    {
        return $this->actingAs($user)->post('/expenses', [
            'expense_date' => $date ?? now()->toDateString(), 'category_id' => $this->category->id,
            'amount' => $amount, 'payment_method' => 'cash',
        ]);
    }

    // ---------- Approval ----------

    public function test_staff_expense_is_pending_and_admin_expense_is_approved(): void
    {
        $this->post_expense($this->staff, 100);
        $this->post_expense($this->admin, 200);

        $this->assertSame('pending', Expense::where('user_id', $this->staff->id)->first()->status);
        $admins = Expense::where('user_id', $this->admin->id)->first();
        $this->assertSame('approved', $admins->status);
        $this->assertSame($this->admin->id, $admins->approved_by);
    }

    public function test_pending_expense_not_counted_until_approved(): void
    {
        Fund::create(['user_id' => $this->admin->id, 'fund_date' => now(), 'amount' => 1000, 'source' => 'Owner']);
        $this->post_expense($this->staff, 300);
        $this->assertEquals(1000, Fund::balance());

        $expense = Expense::first();
        $this->actingAs($this->admin)->post("/approvals/{$expense->id}/approve")->assertRedirect();

        $this->assertSame('approved', $expense->fresh()->status);
        $this->assertEquals(700, Fund::balance());
    }

    public function test_reject_requires_reason_and_staff_can_resubmit(): void
    {
        $this->post_expense($this->staff, 300);
        $expense = Expense::first();

        $this->actingAs($this->admin)->post("/approvals/{$expense->id}/reject", [])->assertSessionHasErrors('rejection_reason');
        $this->actingAs($this->admin)->post("/approvals/{$expense->id}/reject", ['rejection_reason' => 'No receipt']);
        $this->assertSame('rejected', $expense->fresh()->status);

        // Staff fixes it -> back to pending, reason cleared.
        $this->actingAs($this->staff)->put("/expenses/{$expense->id}", [
            'expense_date' => now()->toDateString(), 'category_id' => $this->category->id,
            'amount' => 250, 'payment_method' => 'cash',
        ])->assertRedirect('/expenses');
        $fresh = $expense->fresh();
        $this->assertSame('pending', $fresh->status);
        $this->assertNull($fresh->rejection_reason);
    }

    public function test_staff_cannot_change_approved_expense_or_approve(): void
    {
        $this->post_expense($this->staff, 300);
        $expense = Expense::first();
        $this->actingAs($this->staff)->post("/approvals/{$expense->id}/approve")->assertForbidden();

        $expense->update(['status' => 'approved']);
        $this->actingAs($this->staff)->get("/expenses/{$expense->id}/edit")->assertForbidden();
        $this->actingAs($this->staff)->delete("/expenses/{$expense->id}")->assertForbidden();
    }

    public function test_bulk_approve_only_touches_pending(): void
    {
        $this->post_expense($this->staff, 100);
        $this->post_expense($this->staff, 200);
        $ids = Expense::pluck('id')->all();
        Expense::find($ids[1])->update(['status' => 'rejected', 'rejection_reason' => 'x']);

        $this->actingAs($this->admin)->post('/approvals/bulk', ['ids' => $ids])->assertSessionHas('success');

        $this->assertSame('approved', Expense::find($ids[0])->status);
        $this->assertSame('rejected', Expense::find($ids[1])->status);
    }

    public function test_reports_exclude_pending(): void
    {
        $this->post_expense($this->admin, 500);
        $this->post_expense($this->staff, 777);

        $this->actingAs($this->admin)->get('/reports')
            ->assertSee('500.00')
            ->assertSee('pending expense(s) worth')
            ->assertViewHas('total', fn ($t) => (float) $t === 500.0);
    }

    // ---------- Budget ----------

    public function test_budget_sheet_saves_updates_and_removes(): void
    {
        $month = now()->format('Y-m');
        $this->actingAs($this->admin)->post('/budgets', [
            'month' => $month, 'overall' => 5000, 'amounts' => [$this->category->id => 1000],
        ])->assertRedirect();
        $this->assertSame(2, Budget::count());

        $this->actingAs($this->admin)->post('/budgets', [
            'month' => $month, 'overall' => '', 'amounts' => [$this->category->id => 1500],
        ]);
        $this->assertSame(1, Budget::count());
        $this->assertEquals(1500, Budget::first()->amount);

        $this->actingAs($this->admin)->get('/budgets?month='.$month)->assertOk()->assertSee('Stationery');
    }

    public function test_budget_warning_after_expense_and_usage_levels(): void
    {
        Budget::create(['month' => now()->startOfMonth(), 'category_id' => $this->category->id, 'amount' => 1000]);

        $this->post_expense($this->admin, 500)->assertSessionHas('warning', []);
        $this->post_expense($this->admin, 400)->assertSessionHas('warning', fn ($w) => count($w) === 1); // 90% -> warning
        $this->assertSame('warning', Budget::usageFor(now())->first()['level']);

        $this->post_expense($this->admin, 200);
        $this->assertSame('over', Budget::usageFor(now())->first()['level']);
        $this->actingAs($this->admin)->get('/dashboard')->assertSee('Over budget');
    }

    public function test_copy_previous_month_budget(): void
    {
        $prev = now()->startOfMonth()->subMonth();
        Budget::create(['month' => $prev, 'category_id' => null, 'amount' => 9000]);

        $this->actingAs($this->admin)->post('/budgets/copy', ['month' => now()->format('Y-m')]);

        $this->assertTrue(Budget::whereDate('month', now()->startOfMonth())->where('amount', 9000)->exists());
    }

    // ---------- Recurring ----------

    private function recurring(array $attrs = []): RecurringExpense
    {
        return RecurringExpense::create($attrs + [
            'title' => 'Rent', 'category_id' => $this->category->id, 'user_id' => $this->admin->id,
            'amount' => 1000, 'payment_method' => 'bank', 'frequency' => 'monthly',
            'start_date' => '2026-01-31', 'next_due_date' => '2026-01-31', 'auto_create' => true,
        ]);
    }

    public function test_monthly_due_dates_keep_day_and_clamp_short_months(): void
    {
        $r = $this->recurring();
        $this->assertSame('2026-02-28', $r->dueDateAfter(Carbon::parse('2026-01-31'))->toDateString());
        $this->assertSame('2026-03-31', $r->dueDateAfter(Carbon::parse('2026-02-28'))->toDateString());

        $r->frequency = 'weekly';
        $this->assertSame('2026-02-07', $r->dueDateAfter(Carbon::parse('2026-01-31'))->toDateString());

        $r->frequency = 'yearly';
        $this->assertSame('2027-01-31', $r->dueDateAfter(Carbon::parse('2026-01-31'))->toDateString());
    }

    public function test_generate_due_catches_up_and_respects_end_date(): void
    {
        Carbon::setTestNow('2026-04-15');
        $auto = $this->recurring(['end_date' => '2026-03-31']);
        $manual = $this->recurring(['title' => 'Internet', 'auto_create' => false]);

        $count = RecurringExpense::generateDue();

        $this->assertSame(3, $count); // Jan 31, Feb 28, Mar 31
        $this->assertEquals(
            ['2026-01-31', '2026-02-28', '2026-03-31'],
            $auto->expenses()->orderBy('expense_date')->pluck('expense_date')->map->toDateString()->all()
        );
        $this->assertFalse($auto->fresh()->is_active);
        $this->assertSame(0, $manual->expenses()->count());
        $this->assertTrue($auto->expenses()->first()->isApproved());
    }

    public function test_pay_now_and_skip(): void
    {
        $r = $this->recurring(['auto_create' => false]);

        $this->actingAs($this->admin)->post("/recurring/{$r->id}/pay")->assertRedirect();
        $this->assertSame(1, $r->expenses()->count());
        $this->assertSame('2026-02-28', $r->fresh()->next_due_date->toDateString());

        $this->actingAs($this->admin)->post("/recurring/{$r->id}/skip");
        $this->assertSame('2026-03-31', $r->fresh()->next_due_date->toDateString());
        $this->assertSame(1, $r->expenses()->count());
    }

    public function test_recurring_crud_and_console_command(): void
    {
        $this->actingAs($this->admin)->post('/recurring', [
            'title' => 'Internet', 'category_id' => $this->category->id, 'amount' => 2500,
            'payment_method' => 'bkash', 'frequency' => 'monthly', 'start_date' => now()->toDateString(),
            'auto_create' => 1, 'is_active' => 1,
        ])->assertRedirect('/recurring');

        $this->actingAs($this->admin)->get('/recurring')->assertOk()->assertSee('Internet');
        $this->actingAs($this->staff)->get('/recurring')->assertForbidden();

        $this->artisan('expenses:generate-recurring')->expectsOutput('Created 1 recurring expense(s).')->assertSuccessful();
    }

    public function test_new_pages_load(): void
    {
        $this->post_expense($this->staff);
        $r = $this->recurring();
        foreach (['/approvals', '/budgets', '/recurring', '/recurring/create', "/recurring/{$r->id}/edit", '/dashboard'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
        $this->actingAs($this->staff)->get('/dashboard')->assertOk()->assertSee('waiting for approval');
    }
}
