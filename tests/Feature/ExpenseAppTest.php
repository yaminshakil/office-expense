<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExpenseAppTest extends TestCase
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

    private function expenseFor(User $user, float $amount = 100): Expense
    {
        return Expense::create([
            'category_id' => $this->category->id, 'user_id' => $user->id,
            'expense_date' => now()->toDateString(), 'amount' => $amount, 'payment_method' => 'cash',
            'status' => 'approved',
        ]);
    }

    public function test_pages_load_for_admin(): void
    {
        $this->expenseFor($this->admin);
        $e = $this->expenseFor($this->staff);

        foreach (['/dashboard', '/expenses', '/expenses/create', "/expenses/{$e->id}", "/expenses/{$e->id}/edit",
                  '/funds', '/funds/create', '/categories', '/categories/create', '/users', '/users/create', '/reports'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
    }

    public function test_staff_cannot_open_admin_pages(): void
    {
        foreach (['/funds', '/categories', '/users', '/reports', '/reports/pdf'] as $url) {
            $this->actingAs($this->staff)->get($url)->assertForbidden();
        }
        $this->actingAs($this->staff)->get('/dashboard')->assertOk();
    }

    public function test_staff_sees_and_edits_only_own_expenses(): void
    {
        $mine = $this->expenseFor($this->staff, 111);
        $mine->update(['status' => 'pending']); // staff may only edit before approval
        $others = $this->expenseFor($this->admin, 999);

        $this->actingAs($this->staff)->get('/expenses')->assertSee('111.00')->assertDontSee('999.00');
        $this->actingAs($this->staff)->get("/expenses/{$others->id}")->assertForbidden();
        $this->actingAs($this->staff)->delete("/expenses/{$others->id}")->assertForbidden();
        $this->actingAs($this->staff)->get("/expenses/{$mine->id}/edit")->assertOk();
    }

    public function test_expense_can_be_created_with_receipt(): void
    {
        Storage::fake('public');

        $this->actingAs($this->staff)->post('/expenses', [
            'expense_date' => now()->toDateString(), 'category_id' => $this->category->id,
            'amount' => 250.50, 'payment_method' => 'bkash', 'paid_to' => 'Shop',
            'receipt' => UploadedFile::fake()->image('receipt.jpg'),
        ])->assertRedirect('/expenses');

        $expense = Expense::first();
        $this->assertSame($this->staff->id, $expense->user_id);
        $this->assertEquals(250.50, $expense->amount);
        Storage::disk('public')->assertExists($expense->receipt_path);
    }

    public function test_expense_validation(): void
    {
        $this->actingAs($this->staff)->post('/expenses', [
            'expense_date' => now()->addDay()->toDateString(), 'category_id' => 999,
            'amount' => -5, 'payment_method' => 'bitcoin',
        ])->assertSessionHasErrors(['expense_date', 'category_id', 'amount', 'payment_method']);
    }

    public function test_balance_is_funds_minus_expenses(): void
    {
        Fund::create(['user_id' => $this->admin->id, 'fund_date' => now(), 'amount' => 1000, 'source' => 'Owner']);
        $this->expenseFor($this->staff, 300);

        $this->assertEquals(700, Fund::balance());
        $this->actingAs($this->admin)->get('/dashboard')->assertSee('৳ 700.00');
    }

    public function test_category_with_expenses_cannot_be_deleted(): void
    {
        $this->expenseFor($this->staff);
        $this->actingAs($this->admin)->delete("/categories/{$this->category->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $this->category->id]);
    }

    public function test_reports_export_pdf_and_excel(): void
    {
        $this->expenseFor($this->staff, 500);

        $this->actingAs($this->admin)->get('/reports')->assertOk()->assertSee('500.00');
        $pdf = $this->actingAs($this->admin)->get('/reports/pdf');
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('content-type'));
        $this->actingAs($this->admin)->get('/reports/excel')->assertOk()->assertDownload();
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $this->staff->update(['is_active' => false]);
        $this->post('/login', ['email' => $this->staff->email, 'password' => 'password']);
        $this->assertGuest();
    }

    public function test_admin_cannot_demote_themselves(): void
    {
        $this->actingAs($this->admin)->put("/users/{$this->admin->id}", [
            'name' => 'A', 'email' => $this->admin->email, 'role' => 'staff',
        ]);
        $this->assertTrue($this->admin->fresh()->isAdmin());
        $this->assertTrue($this->admin->fresh()->is_active);
    }
}
