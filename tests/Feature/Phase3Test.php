<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Expense;
use App\Models\RecurringExpense;
use App\Models\User;
use App\Models\Vendor;
use App\Notifications\BillsDue;
use App\Notifications\BudgetExceeded;
use App\Notifications\ExpenseReviewed;
use App\Notifications\ExpenseSubmitted;
use App\Support\DailyTasks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class Phase3Test extends TestCase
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

    private function submit(User $user, float $amount = 100, ?string $paidTo = null)
    {
        return $this->actingAs($user)->post('/expenses', [
            'expense_date' => now()->toDateString(), 'category_id' => $this->category->id,
            'amount' => $amount, 'payment_method' => 'cash', 'paid_to' => $paidTo,
        ]);
    }

    // ---------- Activity log ----------

    public function test_create_update_delete_are_logged_with_changes(): void
    {
        $this->submit($this->admin, 100);
        $expense = Expense::first();

        $this->actingAs($this->admin)->put("/expenses/{$expense->id}", [
            'expense_date' => now()->toDateString(), 'category_id' => $this->category->id,
            'amount' => 150, 'payment_method' => 'bkash',
        ]);
        $this->actingAs($this->admin)->delete("/expenses/{$expense->id}");

        $logs = ActivityLog::where('subject_type', Expense::class)->where('subject_id', $expense->id)->orderBy('id')->get();
        $this->assertSame(['created', 'updated', 'deleted'], $logs->pluck('action')->all());
        $this->assertSame($this->admin->id, $logs[1]->user_id);
        $this->assertEquals(100, $logs[1]->changes['amount']['old']);
        $this->assertEquals(150, $logs[1]->changes['amount']['new']);
        $this->assertSame('bkash', $logs[1]->changes['payment_method']['new']);
        $this->assertArrayNotHasKey('updated_at', $logs[1]->changes);
    }

    public function test_approval_is_logged_as_approved_and_shown_in_history(): void
    {
        $this->submit($this->staff);
        $expense = Expense::first();
        $this->actingAs($this->admin)->post("/approvals/{$expense->id}/approve");

        $this->assertTrue(ActivityLog::where('action', 'approved')->where('subject_id', $expense->id)->exists());
        $this->actingAs($this->admin)->get("/expenses/{$expense->id}")->assertSee('History')->assertSeeText('Approved by');
    }

    public function test_logins_and_failed_logins_are_logged_and_passwords_never(): void
    {
        $this->post('/login', ['email' => $this->staff->email, 'password' => 'wrong']);
        $this->post('/login', ['email' => $this->staff->email, 'password' => 'password']);

        $this->assertTrue(ActivityLog::where('action', 'login_failed')->exists());
        $this->assertTrue(ActivityLog::where('action', 'login')->where('user_id', $this->staff->id)->exists());

        $this->actingAs($this->admin)->put("/users/{$this->staff->id}", [
            'name' => 'Renamed', 'email' => $this->staff->email, 'role' => 'staff', 'is_active' => 1,
            'password' => 'NewSecret123', 'password_confirmation' => 'NewSecret123',
        ]);
        $log = ActivityLog::where('subject_type', User::class)->where('action', 'updated')->latest('id')->first();
        $this->assertArrayHasKey('name', $log->changes);
        $this->assertArrayNotHasKey('password', $log->changes);
    }

    public function test_activity_page_admin_only_with_filters(): void
    {
        $this->submit($this->admin);
        $this->actingAs($this->admin)->get('/activity?action=created')->assertOk()->assertSee('Expense #');
        $this->actingAs($this->staff)->get('/activity')->assertForbidden();
    }

    // ---------- Vendors ----------

    public function test_paid_to_links_to_vendor_case_insensitively(): void
    {
        $vendor = Vendor::create(['name' => 'Rahim Store']);

        $this->submit($this->admin, 100, '  rahim store ');
        $this->submit($this->admin, 100, 'Unknown Shop');

        $linked = Expense::where('vendor_id', $vendor->id)->first();
        $this->assertNotNull($linked);
        $this->assertSame('Rahim Store', $linked->paid_to);
        $this->assertNull(Expense::where('paid_to', 'Unknown Shop')->first()->vendor_id);
    }

    public function test_new_vendor_links_old_payees_and_rename_syncs(): void
    {
        $this->submit($this->admin, 300, 'Karim Electric');

        $this->actingAs($this->admin)->post('/vendors', ['name' => 'karim electric', 'phone' => '01700000000', 'is_active' => 1])
            ->assertSessionHas('success', fn ($m) => str_contains($m, '1 existing'));
        $vendor = Vendor::first();
        $this->assertSame($vendor->id, Expense::first()->vendor_id);

        $this->actingAs($this->admin)->put("/vendors/{$vendor->id}", ['name' => 'Karim Electric Co.', 'is_active' => 1]);
        $this->assertSame('Karim Electric Co.', Expense::first()->paid_to);

        $this->actingAs($this->admin)->get("/vendors/{$vendor->id}")->assertOk()->assertSee('300.00');
        $this->actingAs($this->admin)->delete("/vendors/{$vendor->id}")->assertSessionHas('error');
        $this->actingAs($this->admin)->get('/reports?vendor_id='.$vendor->id)->assertOk()->assertSee('Top Vendors');
    }

    public function test_vendor_pages_admin_only(): void
    {
        $this->actingAs($this->admin)->get('/vendors')->assertOk();
        $this->actingAs($this->admin)->get('/vendors/create')->assertOk();
        $this->actingAs($this->staff)->get('/vendors')->assertForbidden();
        // Staff still gets suggestions on the expense form.
        Vendor::create(['name' => 'Suggest Me']);
        $this->actingAs($this->staff)->get('/expenses/create')->assertSee('Suggest Me');
    }

    // ---------- Notifications ----------

    public function test_staff_submission_notifies_admins_and_review_notifies_staff(): void
    {
        Notification::fake();

        $this->submit($this->staff, 250);
        Notification::assertSentTo($this->admin, ExpenseSubmitted::class);
        Notification::assertNotSentTo($this->staff, ExpenseSubmitted::class);

        $expense = Expense::first();
        $this->actingAs($this->admin)->post("/approvals/{$expense->id}/reject", ['rejection_reason' => 'No receipt']);
        Notification::assertSentTo($this->staff, ExpenseReviewed::class, fn ($n) => str_contains($n->message(), 'No receipt'));
    }

    public function test_admin_own_expense_sends_no_approval_notifications(): void
    {
        Notification::fake();
        $this->submit($this->admin, 250);
        Notification::assertNothingSent();
    }

    public function test_budget_exceeded_notifies_once_on_crossing(): void
    {
        Notification::fake();
        Budget::create(['month' => now()->startOfMonth(), 'category_id' => $this->category->id, 'amount' => 1000]);

        $this->submit($this->admin, 900);
        Notification::assertNotSentTo($this->admin, BudgetExceeded::class);

        $this->submit($this->admin, 200); // crosses 100%
        Notification::assertSentToTimes($this->admin, BudgetExceeded::class, 1);

        $this->submit($this->admin, 50); // already over -> no repeat
        Notification::assertSentToTimes($this->admin, BudgetExceeded::class, 1);
    }

    public function test_daily_bill_reminder_sent_once_per_day(): void
    {
        Notification::fake();
        Cache::flush();
        RecurringExpense::create([
            'title' => 'Internet', 'category_id' => $this->category->id, 'user_id' => $this->admin->id,
            'amount' => 2500, 'payment_method' => 'bkash', 'frequency' => 'monthly',
            'start_date' => now()->subMonth(), 'next_due_date' => now()->subDay(), 'auto_create' => false,
        ]);

        $this->assertSame(1, DailyTasks::run()['reminded']);
        $this->assertSame(0, DailyTasks::run()['reminded']);
        Notification::assertSentToTimes($this->admin, BillsDue::class, 1);
        Notification::assertNotSentTo($this->staff, BillsDue::class);
    }

    public function test_bell_page_open_marks_read_and_email_preference(): void
    {
        $this->submit($this->staff, 120); // real database notification for admin
        $n = $this->admin->unreadNotifications()->first();
        $this->assertNotNull($n);
        $this->assertSame(['database', 'mail'], (new ExpenseSubmitted(Expense::first()))->via($this->admin));

        $this->actingAs($this->admin)->get('/dashboard')->assertSee('New expense needs approval');
        $this->actingAs($this->admin)->get("/notifications/{$n->id}")->assertRedirect(route('approvals.index'));
        $this->assertNotNull($n->fresh()->read_at);

        // Turning email off keeps in-app only.
        $this->actingAs($this->admin)->patch('/profile', ['name' => $this->admin->name, 'email' => $this->admin->email]);
        $this->assertFalse($this->admin->fresh()->email_notifications);
        $this->assertSame(['database'], (new ExpenseSubmitted(Expense::first()))->via($this->admin->fresh()));

        // Someone else's notification cannot be opened.
        $this->actingAs($this->staff)->get("/notifications/{$n->id}")->assertNotFound();
    }

    public function test_failing_mail_does_not_break_submission(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.mailers.smtp.timeout' => 1]);

        $this->submit($this->staff, 99)->assertRedirect('/expenses');
        $this->assertSame(1, $this->admin->notifications()->count());
    }

    public function test_staff_does_not_see_office_budget_alerts(): void
    {
        Budget::create(['month' => now()->startOfMonth(), 'category_id' => $this->category->id, 'amount' => 100]);
        $this->submit($this->staff, 500)->assertSessionHas('warning', []);
        $this->submit($this->admin, 500)->assertSessionHas('warning', fn ($w) => count($w) === 1);
    }
}
