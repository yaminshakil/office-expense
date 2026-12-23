<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\RecurringExpense;
use App\Models\User;
use App\Models\Vendor;
use App\Notifications\AppNotification;
use App\Notifications\ExpenseSubmitted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LanguageTest extends TestCase
{
    use RefreshDatabase;

    private function expense(User $user, array $extra = []): Expense
    {
        $category = Category::firstOrCreate(['name' => 'Office Rent']);

        return Expense::create($extra + [
            'category_id' => $category->id, 'user_id' => $user->id, 'expense_date' => '2026-12-05',
            'amount' => 125000, 'payment_method' => 'cash', 'status' => 'pending', 'paid_to' => 'Rahim Store',
        ]);
    }

    public function test_english_is_the_default(): void
    {
        $this->get('/login')->assertOk()->assertSee('Welcome back')->assertSee('lang="en"', false)->assertSee('বাংলা');
    }

    public function test_guest_choice_is_remembered_on_the_device(): void
    {
        $this->from('/login')->post('/language', ['locale' => 'bn'])->assertRedirect('/login')->assertCookie('locale', 'bn');

        $this->withCookie('locale', 'bn')->get('/login')->assertSee('লগ ইন করুন')->assertSee('lang="bn"', false);
    }

    public function test_user_choice_is_saved_and_wins_over_the_device(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/language', ['locale' => 'bn'])->assertRedirect();
        $this->assertSame('bn', $user->fresh()->locale);

        $this->actingAs($user->fresh())->withCookie('locale', 'en')->get('/dashboard')->assertSee('ড্যাশবোর্ড');
    }

    public function test_unknown_language_is_refused(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/language', ['locale' => 'fr'])->assertSessionHasErrors('locale');
        $this->assertNull($user->fresh()->locale);

        $this->withCookie('locale', '../bn')->get('/dashboard')->assertOk()->assertSee('lang="en"', false);
    }

    public function test_amounts_dates_and_names_in_bangla(): void
    {
        app()->setLocale('bn');

        $this->assertSame('৳ ১,২৫,০০০.০০', taka(125000));
        $this->assertSame('০৫ ডিসেম্বর ২০২৬', Carbon::parse('2026-12-05')->localFormat('d M Y'));
        $this->assertSame('চা-নাস্তা', t_name('Tea & Snacks'));
        $this->assertSame('Our own type', t_name('Our own type'));
        $this->assertSame('validation', t_name('validation')); // also the name of a language file
    }

    public function test_every_page_opens_in_bangla_and_inputs_stay_machine_readable(): void
    {
        $admin = User::factory()->create(['role' => 'admin'])->forceFill(['locale' => 'bn']);
        $admin->save();
        $expense = $this->expense($admin);
        $vendor = Vendor::create(['name' => 'Rahim Store']);
        $fund = Fund::create(['user_id' => $admin->id, 'fund_date' => '2026-12-01', 'amount' => 500, 'source' => 'Owner', 'payment_method' => 'cash']);
        $bill = RecurringExpense::create(['title' => "Net's bill", 'category_id' => $expense->category_id, 'user_id' => $admin->id, 'amount' => 900,
            'payment_method' => 'bkash', 'frequency' => 'monthly', 'start_date' => '2026-12-01', 'next_due_date' => today()->toDateString(), 'auto_create' => false, 'is_active' => true]);
        Budget::create(['month' => today()->startOfMonth()->toDateString(), 'amount' => 100]);

        foreach (['/dashboard', '/expenses', '/expenses/create', "/expenses/{$expense->id}", '/approvals', '/budgets', '/funds', '/funds/create',
            '/recurring', '/recurring/create', "/recurring/{$bill->id}/edit", '/vendors', '/vendors/create', "/vendors/{$vendor->id}", '/categories', '/categories/create',
            '/users', '/users/create', '/activity', '/notifications', '/reports', '/profile'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk()->assertSee('lang="bn"', false);
        }

        $this->get("/expenses/{$expense->id}/edit")->assertOk()->assertSee('value="2026-12-05"', false)->assertSee('value="125000.00"', false);
        $this->get("/funds/{$fund->id}/edit")->assertOk()->assertSee('value="2026-12-01"', false);
        $this->get('/reports/excel')->assertOk();
        $this->get('/reports/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_validation_messages_in_bangla(): void
    {
        $user = User::factory()->create()->forceFill(['locale' => 'bn']);
        $user->save();

        $this->actingAs($user)->post('/expenses', [])->assertSessionHasErrors(['amount' => 'টাকার পরিমাণ দিতে হবে।']);
    }

    public function test_notifications_follow_the_reader(): void
    {
        $staff = User::factory()->create(['name' => 'Karim']);
        $admin = User::factory()->create(['role' => 'admin'])->forceFill(['locale' => 'bn']);
        $admin->save();
        $expense = $this->expense($staff);
        $admin->notify(new ExpenseSubmitted($expense));
        $stored = $admin->notifications()->first();

        $this->assertSame('New expense needs approval', AppNotification::text($stored, 'title'));
        $this->assertStringContainsString('৳ 1,25,000.00', $stored->data['message']);

        app()->setLocale('bn');
        $this->assertSame('নতুন খরচ অনুমোদন করতে হবে', AppNotification::text($stored, 'title'));
        $this->assertStringContainsString('অফিস ভাড়া', AppNotification::text($stored, 'message'));
    }

    public function test_activity_log_is_stored_in_english_and_shown_in_bangla(): void
    {
        app()->setLocale('bn');
        $expense = $this->expense(User::factory()->create());
        $log = ActivityLog::where('subject_type', Expense::class)->latest('id')->first();

        $this->assertSame("Expense #{$expense->id} (৳ 1,25,000.00) created", $log->description);
        $this->assertSame('খরচ #'.num($expense->id).' (৳ ১,২৫,০০০.০০) — তৈরি', $log->local_description);
    }

    /** Fails when someone adds text to the app without its Bangla translation. */
    public function test_no_text_is_missing_its_bangla_translation(): void
    {
        $bangla = json_decode(File::get(lang_path('bn.json')), true, flags: JSON_THROW_ON_ERROR);
        $keys = [];

        foreach ([new \Symfony\Component\Finder\SplFileInfo(base_path('bootstrap/app.php'), '', ''), ...File::allFiles(app_path()), ...File::allFiles(resource_path('views'))] as $file) {
            preg_match_all('/__\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)")/', $file->getContents(), $m, PREG_SET_ORDER);
            foreach ($m as $match) {
                $keys[] = stripslashes($match[1] !== '' ? $match[1] : $match[2]);
            }
        }

        // Text translated from a list or the database instead of written in place.
        $keys = [...$keys, ...array_values(Expense::STATUSES), ...array_values(Expense::PAYMENT_METHODS), ...array_values(RecurringExpense::FREQUENCIES),
            ...array_values(User::ROLES), ...array_values(ActivityLog::SUBJECTS),
            ...array_map(fn ($a) => ucfirst(str_replace('_', ' ', $a)), ActivityLog::ACTIONS),
            'Budgets', 'Money', 'Manage', 'Insights', 'Account', 'Last 3 Months', 'By Category', 'By Payment Method', 'Top Vendors',
            ':count expense(s) waiting for your approval (:amount).', ':count of your expense(s) waiting for approval (:amount).'];

        $missing = array_filter(array_unique($keys), fn ($k) => ! isset($bangla[$k]) && ! trans()->has($k, 'bn', false));
        $this->assertSame([], array_values($missing));
    }
}
