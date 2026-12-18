<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\SignInCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_code_signs_in_invited_user_once(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $this->get('/dashboard')->assertRedirect('/');
        $this->post('/login', ['email' => $user->email])->assertRedirect('/?step=code');
        $code = Notification::sent($user, SignInCode::class)->sole()->code;
        $this->post('/verify', ['code' => '000000'])->assertSessionHasErrors();
        $this->post('/verify', ['code' => $code])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard')->assertOk()->assertSee('Copy prompt')->assertSee(route('connections.index'))->assertDontSee('Research workspace');
        $this->post('/logout');
        $this->post('/verify', ['code' => $code])->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_unlisted_email_never_receives_a_code(): void
    {
        Notification::fake();
        $this->post('/login', ['email' => 'unknown@example.org'])->assertRedirect('/?step=code');
        Notification::assertNothingSent();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_expired_code_is_rejected(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email]);
        $this->travel(11)->minutes();
        $this->post('/verify', ['code' => Notification::sent($user, SignInCode::class)->sole()->code])->assertSessionHasErrors();
        $this->assertGuest();
    }
}
