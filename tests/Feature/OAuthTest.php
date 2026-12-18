<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;

class OAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_discovery_and_callback_validation(): void
    {
        $this->postJson('/mcp')->assertUnauthorized()->assertHeader('WWW-Authenticate', 'Bearer realm="mcp", resource_metadata="'.url('/.well-known/oauth-protected-resource/mcp').'"');
        $this->getJson('/.well-known/oauth-protected-resource/mcp')->assertJsonPath('resource', url('/mcp'));
        $this->getJson('/.well-known/oauth-authorization-server')->assertJsonPath('registration_endpoint', url('/oauth/register'));
        foreach (['https://claude.ai.example.org/cb', 'http://chatgpt.com/cb', 'http://localhost@evil.test/cb', 'https://claude.ai/cb#x'] as $uri) {
            $this->postJson('/oauth/register', ['redirect_uris' => [$uri]])->assertUnprocessable();
        }
    }

    public function test_browser_approval_grants_read_access_until_disconnected(): void
    {
        $redirect = 'http://127.0.0.1:51680/callback';
        $client = $this->postJson('/oauth/register', ['client_name' => 'Example CLI', 'redirect_uris' => [$redirect]])->assertCreated()->json('client_id');
        $verifier = Str::random(64);
        $query = ['client_id' => $client, 'redirect_uri' => $redirect, 'response_type' => 'code', 'state' => 'test-state', 'code_challenge_method' => 'S256', 'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=')];
        $url = '/oauth/authorize?'.http_build_query($query);
        $this->get($url)->assertRedirect(route('login'));
        $user = User::factory()->create();
        $this->actingAs($user)->get($url)->assertOk()->assertSee('Connect Example CLI')->assertSee('Read-only access')
            ->assertSee('the app on this computer')->assertDontSee($redirect)->assertDontSee('Return address');
        $response = $this->post('/oauth/authorize', ['auth_token' => session('authToken')])->assertRedirect();
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $params);
        $this->assertSame('test-state', $params['state']);
        $tokens = $this->post('/oauth/token', ['client_id' => $client, 'redirect_uri' => $redirect, 'code_verifier' => $verifier, 'grant_type' => 'authorization_code', 'code' => $params['code']])->assertOk()->json();
        $this->get('/connections')->assertSee('Example CLI');
        Auth::forgetGuards();
        $request = ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'];
        $this->withToken($tokens['access_token'])->postJson('/mcp', $request)->assertOk()->assertJsonCount(8, 'result.tools');
        Auth::forgetGuards();
        $settings = '/connections/oauth-'.$client;
        $this->actingAs(User::factory()->create())->patch($settings, ['access' => 'write'])->assertNotFound();
        $this->actingAs($user)->patch($settings, ['access' => 'write'])->assertRedirect();
        Auth::forgetGuards();
        $this->withToken($tokens['access_token'])->postJson('/mcp', $request)->assertOk()->assertJsonCount(12, 'result.tools');
        Auth::forgetGuards();
        $this->actingAs($user)->patch($settings, ['access' => 'read'])->assertRedirect();
        Auth::forgetGuards();
        $this->withToken($tokens['access_token'])->postJson('/mcp', $request)->assertOk()->assertJsonCount(10, 'result.tools');
        Auth::forgetGuards();
        $this->actingAs($user)->delete($settings)->assertRedirect();
        $this->assertDatabaseCount('library_permissions', 0);
        Auth::forgetGuards();
        $this->withToken($tokens['access_token'])->postJson('/mcp', $request)->assertUnauthorized();
        $this->withoutToken()->post('/oauth/token', ['grant_type' => 'refresh_token', 'client_id' => $client, 'refresh_token' => $tokens['refresh_token']])->assertStatus(400);
    }
}
