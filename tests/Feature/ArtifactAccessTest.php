<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ArtifactStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArtifactAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_owner_can_open_download_revise_or_delete_an_artifact(): void
    {
        $disk = Storage::fake('local');
        $user = User::factory()->create();
        $artifact = app(ArtifactStore::class)->save($user, 'Private plan', 'sap', 'First draft');
        $url = route('artifacts.download', [$artifact, 1]);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create());
        $this->get(route('artifacts.show', $artifact))->assertNotFound();
        $this->get($url)->assertNotFound();
        $this->get(route('artifacts.file', [$artifact, 1]))->assertForbidden();
        $this->post(route('artifacts.revise', $artifact), ['content' => 'New', 'expected_version' => 1])->assertNotFound();
        $this->delete(route('artifacts.destroy', $artifact))->assertNotFound();
        $this->actingAs($user)->get($url)->assertStreamedContent('First draft');
        $this->delete(route('artifacts.destroy', $artifact))->assertRedirect(route('artifacts.index'));
        $this->assertDatabaseCount('artifacts', 0);
        $disk->assertMissing($artifact->latestVersion->path);
    }

    public function test_manual_token_permissions_change_only_for_the_owner(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('Editor', ['mcp:read'])->accessToken;
        $url = route('connections.update', $token->id);
        $this->actingAs(User::factory()->create())->patch($url, ['access' => 'write'])->assertNotFound();
        $this->assertFalse($user->withAccessToken($token->refresh())->canUseLibrary());
        $this->actingAs($user)->patch($url, ['access' => 'write'])->assertRedirect();
        $this->assertTrue($user->withAccessToken($token->refresh())->canSaveArtifacts());
        $this->patch($url, ['access' => 'read'])->assertRedirect();
        $this->assertFalse($user->withAccessToken($token->refresh())->canSaveArtifacts());
        $this->assertTrue($user->canUseLibrary());
        $this->patch($url, ['access' => 'none'])->assertRedirect();
        $this->assertFalse($user->withAccessToken($token->refresh())->canUseLibrary());
    }
}
