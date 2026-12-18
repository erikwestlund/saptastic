<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class ConnectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_access_is_private_and_token_names_are_required(): void
    {
        $this->get('/connections')->assertRedirect(route('login'));
        $this->post('/connections', ['name' => 'test'])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())
            ->post('/connections', ['name' => '  '])->assertSessionHasErrors('name');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_user_can_copy_a_token_once_then_revoke_it(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/connections', ['name' => 'Laptop'])
            ->assertRedirect(route('connections.index'));

        $page = $this->get('/connections')->assertOk()->assertSee('Laptop')
            ->assertSee('claude mcp add')->assertSee('Register automatically')
            ->assertSee('Copy token');
        $this->assertTrue($page->headers->hasCacheControlDirective('no-store'));
        $secret = $page->viewData('newToken');
        $token = PersonalAccessToken::findToken($secret);
        $this->assertTrue($token->tokenable->is($user));
        $page->assertSee($secret);

        $this->get('/connections?app=chatgpt')->assertOk()->assertSee('Laptop')->assertSee('codex mcp add')->assertSee('codex mcp login saptastic')
            ->assertDontSee($secret)->assertDontSee('Copy token');
        $this->delete(route('connections.destroy', $token))->assertRedirect(route('connections.index'));
        $this->assertNull(PersonalAccessToken::findToken($secret));
    }

    public function test_other_users_tokens_are_hidden_and_cannot_be_revoked(): void
    {
        $token = User::factory()->create()->createToken('Other computer');
        $this->actingAs(User::factory()->create())->get('/connections')->assertOk()->assertDontSee('Other computer');
        $this->delete(route('connections.destroy', $token->accessToken))->assertNotFound();
        $this->assertModelExists($token->accessToken);
    }
}
