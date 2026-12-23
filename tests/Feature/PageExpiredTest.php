<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageExpiredTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Laravel skips the token check while testing; turn it on here.
        $this->app->bind(ValidateCsrfToken::class, fn ($app) => new class($app, $app['encrypter']) extends ValidateCsrfToken
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });
    }

    public function test_old_sign_in_page_goes_back_to_sign_in_with_a_message(): void
    {
        $this->post('/login', ['_token' => 'old', 'email' => 'a@office.test', 'password' => 'secret'])
            ->assertRedirect('/login')
            ->assertSessionHas('status', 'This page was open for too long. Please try again.')
            ->assertSessionHasInput('email', 'a@office.test');
        $this->assertNull(session()->getOldInput('password'));
        $this->assertGuest();
    }

    public function test_old_form_keeps_what_the_user_typed(): void
    {
        $this->actingAs(User::factory()->create())->from('/expenses/create')
            ->post('/expenses', ['_token' => 'old', 'description' => 'Tea'])
            ->assertRedirect('/expenses/create')->assertSessionHas('error')->assertSessionHasInput('description', 'Tea');
    }
}
