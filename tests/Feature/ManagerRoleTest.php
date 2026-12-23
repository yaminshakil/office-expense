<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\RecurringExpense;
use App\Models\User;
use App\Models\Vendor;
use App\Support\DailyTasks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagerRoleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $staff;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Boss']);
        $this->manager = User::factory()->create(['role' => 'manager', 'name' => 'Mina']);
        $this->staff = User::factory()->create(['role' => 'staff', 'name' => 'Karim']);
        $this->category = Category::create(['name' => 'Transport']);
    }

    private function submit(User $user, int $amount = 100): Expense
    {
        $this->actingAs($user)->post('/expenses', [
            'expense_date' => today()->toDateString(), 'category_id' => $this->category->id,
            'amount' => $amount, 'payment_method' => 'cash', 'description' => "Trip by {$user->name}",
        ])->assertSessionHasNoErrors();

        return Expense::latest('id')->first();
    }

    public function test_manager_sees_everyones_expenses_and_reviews_staff_ones(): void
    {
        $a = $this->submit($this->staff);
        $b = $this->submit($this->staff);
        $c = $this->submit($this->staff);

        $this->actingAs($this->manager)->get('/expenses')->assertSee('Trip by Karim');
        $this->get("/expenses/{$a->id}")->assertOk()->assertSee('✓ Approve');
        $this->post("/approvals/{$a->id}/approve")->assertRedirect();
        $this->post("/approvals/{$b->id}/reject", ['rejection_reason' => 'No receipt'])->assertRedirect();
        $this->post('/approvals/bulk', ['ids' => [$c->id]])->assertRedirect();

        $this->assertSame(['approved', 'rejected', 'approved'], Expense::orderBy('id')->pluck('status')->all());
        $this->assertSame($this->manager->id, $a->fresh()->approved_by);
    }

    public function test_manager_cannot_approve_own_or_another_managers_expense(): void
    {
        $other = User::factory()->create(['role' => 'manager']);
        $own = $this->submit($this->manager);
        $others = $this->submit($other);
        $this->assertTrue($own->isPending());

        $this->actingAs($this->manager);
        foreach ([$own, $others] as $e) {
            $this->post("/approvals/{$e->id}/approve")->assertForbidden();
            $this->post("/approvals/{$e->id}/reject", ['rejection_reason' => 'x'])->assertForbidden();
            $this->get("/expenses/{$e->id}")->assertOk()->assertDontSee('✓ Approve');
        }
        $this->post('/approvals/bulk', ['ids' => [$own->id, $others->id]]);
        $this->assertSame(2, Expense::pending()->count());
        $this->get('/approvals')->assertSee('Nothing waiting for approval.');

        $this->actingAs($this->admin)->post("/approvals/{$own->id}/approve")->assertRedirect();
        $this->assertTrue($own->fresh()->isApproved());
    }

    public function test_manager_changes_only_own_expenses_until_approved(): void
    {
        $staffs = $this->submit($this->staff);
        $own = $this->submit($this->manager);
        $data = ['expense_date' => today()->toDateString(), 'category_id' => $this->category->id, 'amount' => 999, 'payment_method' => 'cash'];

        $this->actingAs($this->manager);
        $this->get("/expenses/{$staffs->id}/edit")->assertForbidden();
        $this->put("/expenses/{$staffs->id}", $data)->assertForbidden();
        $this->delete("/expenses/{$staffs->id}")->assertForbidden();
        $this->assertEquals(100, $staffs->fresh()->amount);

        $this->put("/expenses/{$own->id}", $data)->assertRedirect();
        $this->assertEquals(999, $own->fresh()->amount);
        $this->assertTrue($own->fresh()->isPending());

        $own->update(['status' => 'approved', 'approved_by' => $this->admin->id]);
        $this->put("/expenses/{$own->id}", $data)->assertForbidden();
        $this->delete("/expenses/{$own->id}")->assertForbidden();
    }

    public function test_manager_opens_office_pages_but_money_in_and_budget_are_view_only(): void
    {
        $fund = Fund::create(['user_id' => $this->admin->id, 'fund_date' => today(), 'amount' => 5000, 'source' => 'Owner', 'payment_method' => 'cash']);
        Budget::create(['month' => today()->startOfMonth(), 'amount' => 700]);
        $this->actingAs($this->manager);

        foreach (['/dashboard', '/approvals', '/recurring', '/recurring/create', '/vendors', '/vendors/create', '/reports', '/reports/pdf', '/reports/excel'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/dashboard')->assertSee('Current Balance')->assertDontSee('Add Money In');
        $this->get('/funds')->assertOk()->assertSee('Owner')->assertDontSee('Add Money In')->assertDontSee("/funds/{$fund->id}");
        $this->get('/budgets')->assertOk()->assertSee('৳ 700.00')->assertDontSee('Save Budget');

        $this->get('/funds/create')->assertForbidden();
        $this->post('/funds', [])->assertForbidden();
        $this->get("/funds/{$fund->id}/edit")->assertForbidden();
        $this->put("/funds/{$fund->id}", [])->assertForbidden();
        $this->delete("/funds/{$fund->id}")->assertForbidden();
        $this->post('/budgets', ['month' => today()->format('Y-m'), 'overall' => 1])->assertForbidden();
        $this->post('/budgets/copy', ['month' => today()->format('Y-m')])->assertForbidden();
        $this->assertEquals(700, Budget::first()->amount);
    }

    public function test_manager_cannot_open_admin_pages_or_change_roles(): void
    {
        $this->actingAs($this->manager);
        foreach (['/users', '/users/create', "/users/{$this->manager->id}/edit", '/categories', '/categories/create', '/activity'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->put("/users/{$this->manager->id}", ['name' => 'M', 'email' => 'm@office.test', 'role' => 'admin'])->assertForbidden();
        $this->post('/users', ['name' => 'X', 'email' => 'x@office.test', 'role' => 'admin'])->assertForbidden();
        $this->post('/categories', ['name' => 'New'])->assertForbidden();
        $this->patch('/profile', ['name' => 'Mina', 'email' => $this->manager->email, 'role' => 'admin']);
        $this->assertSame('manager', $this->manager->fresh()->role);

        $this->get('/dashboard')->assertSee('Regular Bills')->assertDontSee('Activity History')->assertDontSee('Expense Types');
    }

    public function test_manager_runs_bills_and_vendors(): void
    {
        $this->actingAs($this->manager)->post('/vendors', ['name' => 'Rahim Store', 'is_active' => 1])->assertRedirect();
        $this->assertTrue(Vendor::where('name', 'Rahim Store')->exists());

        $this->post('/recurring', ['title' => 'Internet', 'category_id' => $this->category->id, 'amount' => 900, 'payment_method' => 'cash',
            'frequency' => 'monthly', 'start_date' => today()->toDateString(), 'is_active' => 1])->assertSessionHasNoErrors();
        $this->post('/recurring/'.RecurringExpense::first()->id.'/pay')->assertRedirect();
        $this->assertTrue(Expense::first()->isApproved());
    }

    public function test_notifications_go_to_the_people_who_can_act(): void
    {
        $this->submit($this->staff);
        $this->assertSame([1, 1], [$this->admin->notifications()->count(), $this->manager->notifications()->count()]);

        $this->submit($this->manager); // only an admin can approve this one
        $this->assertSame([2, 1], [$this->admin->notifications()->count(), $this->manager->notifications()->count()]);

        RecurringExpense::create(['title' => 'Rent', 'category_id' => $this->category->id, 'user_id' => $this->admin->id, 'amount' => 900, 'payment_method' => 'cash',
            'frequency' => 'monthly', 'start_date' => today(), 'next_due_date' => today(), 'auto_create' => false, 'is_active' => true]);
        cache()->flush();
        DailyTasks::run();
        $this->assertSame(2, $this->manager->notifications()->count());
        $this->assertSame(0, $this->staff->notifications()->count());
    }

    public function test_admin_is_told_when_their_own_entry_breaks_a_budget(): void
    {
        Budget::create(['month' => today()->startOfMonth(), 'category_id' => $this->category->id, 'amount' => 100]);

        // Browsers send every form value as text.
        $this->actingAs($this->admin)->post('/expenses', [
            'expense_date' => today()->toDateString(), 'category_id' => (string) $this->category->id, 'amount' => '150', 'payment_method' => 'cash',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Budget exceeded: Transport', $this->admin->notifications()->first()?->data['title']);
    }

    public function test_switching_a_user_off_ends_their_session(): void
    {
        $this->actingAs($this->staff)->get('/dashboard')->assertOk();
        $this->staff->update(['is_active' => false]);

        $this->get('/expenses')->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->get('/login')->assertOk();
    }

    public function test_admin_can_make_a_manager_and_staff_stay_restricted(): void
    {
        $this->actingAs($this->admin)->get('/users/create')->assertSee('value="manager"', false);
        $this->put("/users/{$this->staff->id}", ['name' => 'Karim', 'email' => $this->staff->email, 'role' => 'manager', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($this->staff->fresh()->isManager());

        $staff = User::factory()->create(['role' => 'staff']);
        $this->actingAs($staff);
        foreach (['/approvals', '/budgets', '/funds', '/recurring', '/vendors', '/reports', '/users'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->get('/expenses/'.$this->submit($this->manager)->id);
        $this->actingAs($staff)->get('/expenses/'.Expense::first()->id)->assertForbidden();
    }
}
