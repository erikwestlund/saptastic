<?php

namespace Tests\Feature;

use App\Models\Artifact;
use App\Models\Guideline;
use App\Models\Publication;
use App\Models\Skill;
use App\Models\User;
use App\Services\ArtifactStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class McpServerTest extends TestCase
{
    use RefreshDatabase;

    public function test_tools_are_discoverable_only_with_a_valid_token(): void
    {
        $this->rpc('tools/list')->assertUnauthorized();
        $this->withToken('unknown')->rpc('tools/list')->assertUnauthorized();

        $this->connect();
        $response = $this->rpc('tools/list')->assertOk();
        $this->assertEqualsCanonicalizing([
            'list_skills', 'get_skill', 'list_guidelines', 'get_guideline',
            'list_publications', 'search_publications', 'read_publication', 'get_publication_file',
        ], array_column($response->json('result.tools'), 'name'));
    }

    public function test_only_published_skills_can_be_listed_and_read(): void
    {
        $this->connect();
        $published = Skill::factory()->create(['is_published' => true]);
        $draft = Skill::factory()->create(['is_published' => false]);
        $this->tool('list_skills')
            ->assertJsonCount(1, 'result.structuredContent.skills')
            ->assertJsonPath('result.structuredContent.skills.0.slug', $published->slug);
        $this->tool('get_skill', ['slug' => $published->slug])
            ->assertJsonPath('result.structuredContent.instructions', $published->instructions);
        $this->tool('get_skill', ['slug' => $draft->slug])->assertJsonPath('result.isError', true);
    }

    public function test_guidance_is_scoped_and_includes_examples_and_sources(): void
    {
        $owner = $this->connect();
        $sample = Guideline::factory()->create(['user_id' => null, 'source' => 'Example reference']);
        $mine = Guideline::factory()->create(['user_id' => $owner->id, 'instructions' => 'Estimate missingness']);
        $other = Guideline::factory()->create(['instructions' => 'Estimate missingness']);

        $this->tool('list_guidelines')->assertJsonCount(2, 'result.structuredContent.guidelines');
        $this->tool('list_guidelines', ['query' => 'missingness'])
            ->assertJsonCount(1, 'result.structuredContent.guidelines')
            ->assertJsonPath('result.structuredContent.guidelines.0.id', $mine->id);
        $this->tool('get_guideline', ['id' => $sample->id])
            ->assertJsonPath('result.structuredContent.source', 'Example reference')
            ->assertJsonPath('result.structuredContent.example', true)
            ->assertJsonPath('result.structuredContent.version', 1);
        $this->tool('get_guideline', ['id' => $other->id])->assertJsonPath('result.isError', true);
    }

    public function test_publication_search_returns_only_owned_pages_and_preserves_citations(): void
    {
        $mine = Publication::factory()->for($this->connect())->create(['title' => 'Clinical findings']);
        $other = Publication::factory()->create();
        foreach ([$mine, $other] as $paper) {
            $paper->pages()->create(['page_number' => 1, 'content' => '95x confidence']);
            $paper->pages()->create(['page_number' => 2, 'content' => '95% confidence', 'ocr' => true]);
        }

        $this->tool('list_publications', ['query' => 'clinical'])->assertJsonCount(1, 'result.structuredContent.publications')
            ->assertJsonPath('result.structuredContent.publications.0.id', $mine->id);
        $this->tool('search_publications', ['query' => '95% CONFIDENCE'])
            ->assertJsonCount(1, 'result.structuredContent.matches')
            ->assertJsonPath('result.structuredContent.matches.0.page', 2)
            ->assertJsonPath('result.structuredContent.matches.0.id', $mine->id);
        $this->tool('read_publication', ['id' => $mine->id, 'page' => 2])
            ->assertJsonPath('result.structuredContent.content', '95% confidence')
            ->assertJsonPath('result.structuredContent.ocr', true);
        $this->tool('read_publication', ['id' => $mine->id, 'page' => 0])->assertJsonPath('result.isError', true);
        $mine->pages()->create(['page_number' => 3, 'content' => str_repeat('é', 12000).'Discussion']);
        $offset = $this->tool('read_publication', ['id' => $mine->id, 'page' => 3])->json('result.structuredContent.next_offset');
        $this->tool('read_publication', ['id' => $mine->id, 'page' => 3, 'offset' => $offset])
            ->assertJsonPath('result.structuredContent.content', 'Discussion');
        $this->tool('read_publication', ['id' => $other->id])->assertJsonPath('result.isError', true);
        $this->tool('search_publications', ['query' => 'confidence', 'id' => $other->id])
            ->assertJsonCount(0, 'result.structuredContent.matches');
    }

    public function test_private_pdf_links_expire_and_cannot_be_requested_for_another_user(): void
    {
        Storage::fake('local')->put('doc.pdf', '%PDF-test');
        $mine = Publication::factory()->for($this->connect())->create();
        $other = Publication::factory()->create();

        foreach ([$mine, $other] as $paper) {
            $paper->attachment()->create([
                'disk' => 'local', 'path' => 'doc.pdf', 'original_filename' => 'doc.pdf',
                'mime_type' => 'application/pdf', 'size' => 9, 'sha256' => hash('sha256', '%PDF-test'),
            ]);
        }

        $this->tool('get_publication_file', ['id' => $other->id])->assertJsonPath('result.isError', true);
        $link = $this->tool('get_publication_file', ['id' => $mine->id])
            ->assertJsonPath('result.isError', false)->json('result.structuredContent.url');
        $this->withoutToken()->get($link)->assertOk()->assertStreamedContent('%PDF-test');
        $this->travel(6)->minutes();
        $this->get($link)->assertForbidden();
    }

    public function test_legacy_and_read_only_tokens_cannot_call_hidden_tools(): void
    {
        $this->connect(['mcp:read']);
        $this->rpc('tools/call', ['name' => 'list_artifacts'])->assertJsonPath('error.code', -32602);
        Auth::forgetGuards();
        $this->connect(['library:read']);
        $names = array_column($this->rpc('tools/list')->assertOk()->json('result.tools'), 'name');
        $this->assertCount(10, $names);
        $this->assertContains('list_artifacts', $names);
        $this->assertContains('read_artifact', $names);
        foreach (['save_artifact', 'request_artifact_upload'] as $name) {
            $this->assertNotContains($name, $names);
            $this->rpc('tools/call', ['name' => $name])->assertJsonPath('error.code', -32602);
        }
        $this->assertDatabaseCount('artifacts', 0);
    }

    public function test_writers_can_save_revisions_and_read_specific_versions_without_losing_changes(): void
    {
        Storage::fake();
        $this->connect(['library:write']);
        $this->rpc('tools/list')->assertOk()->assertJsonCount(12, 'result.tools');
        $draft = ['title' => 'Primary outcome', 'kind' => 'sap', 'content' => str_repeat('é', 12000).'Last'];
        $id = $this->tool('save_artifact', $draft)
            ->assertJsonPath('result.structuredContent.version', 1)
            ->json('result.structuredContent.id');
        $revision = ['id' => $id, 'expected_version' => 1, 'content' => 'Revised'] + $draft;
        $this->tool('save_artifact', $revision)->assertJsonPath('result.structuredContent.version', 2);
        $this->tool('save_artifact', $revision)->assertJsonPath('result.isError', true);
        $this->tool('save_artifact', ['id' => $id] + $draft)->assertJsonPath('result.isError', true);
        $this->tool('save_artifact', ['title' => 'Changed', 'expected_version' => 2] + $revision)
            ->assertJsonPath('result.isError', true);
        $this->tool('read_artifact', ['id' => $id])
            ->assertJsonPath('result.structuredContent.version', 2)
            ->assertJsonPath('result.structuredContent.source', 'mcp')
            ->assertJsonPath('result.structuredContent.content', 'Revised');
        $offset = $this->tool('read_artifact', ['id' => $id, 'version' => 1])
            ->assertJsonPath('result.structuredContent.current_version', 2)
            ->json('result.structuredContent.next_offset');
        $this->tool('read_artifact', ['id' => $id, 'version' => 1, 'offset' => $offset])
            ->assertJsonPath('result.structuredContent.content', 'Last');
        $this->tool('read_artifact', ['id' => $id, 'version' => 3])->assertJsonPath('result.isError', true);
        $this->assertDatabaseCount('artifact_versions', 2);
    }

    public function test_other_users_artifacts_cannot_be_found_read_or_revised(): void
    {
        Storage::fake();
        $owner = $this->connect(['library:write']);
        $mine = app(ArtifactStore::class)->save($owner, 'Study notes', 'note', 'My notes');
        $other = app(ArtifactStore::class)->save(User::factory()->create(), 'Study notes', 'note', 'Private');
        $this->tool('list_artifacts', ['query' => 'study'])
            ->assertJsonCount(1, 'result.structuredContent.artifacts')
            ->assertJsonPath('result.structuredContent.artifacts.0.id', $mine->id);
        $this->tool('read_artifact', ['id' => $other->id])->assertJsonPath('result.isError', true);
        $this->tool('save_artifact', [
            'id' => $other->id, 'title' => $other->title, 'kind' => $other->kind,
            'expected_version' => 1, 'content' => 'Revised',
        ])->assertJsonPath('result.isError', true);
        $this->assertSame(1, $other->fresh()->version);
    }

    public function test_file_upload_link_is_single_use_and_download_expires(): void
    {
        Storage::fake();
        $this->connect(['library:write']);
        $url = $this->tool('request_artifact_upload', ['title' => 'Results', 'kind' => 'report'])
            ->assertJsonPath('result.structuredContent.field', 'file')->json('result.structuredContent.upload_url');
        $this->withoutToken()->post($url, ['file' => UploadedFile::fake()->createWithContent('report.txt', 'Example results')])
            ->assertSuccessful();
        $this->post($url, ['file' => UploadedFile::fake()->createWithContent('again.txt', 'Second')])->assertClientError();
        $artifact = Artifact::sole();
        $this->withToken($artifact->user->createToken('Reader', ['library:read'])->plainTextToken);
        Auth::forgetGuards();
        $link = $this->tool('read_artifact', ['id' => $artifact->id])
            ->assertJsonPath('result.structuredContent.source', 'mcp')
            ->json('result.structuredContent.download_url');
        $this->withoutToken()->get($link)->assertOk()->assertStreamedContent('Example results');
        $this->travel(6)->minutes();
        $this->get($link)->assertForbidden();
    }

    public function test_an_upload_grant_cannot_outlive_its_deadline_or_issuing_token(): void
    {
        Storage::fake();
        $user = $this->connect(['library:write']);
        $grant = fn () => $this->tool('request_artifact_upload', ['title' => 'Notes', 'kind' => 'note'])
            ->json('result.structuredContent.upload_url');
        $expired = $grant();
        $this->travel(11)->minutes();
        $revoked = $grant();
        $this->withoutToken()->post($expired, ['file' => UploadedFile::fake()->createWithContent('notes.txt', 'Example')])
            ->assertGone();
        $user->tokens()->delete();
        Auth::forgetGuards();
        $this->post($revoked, ['file' => UploadedFile::fake()->createWithContent('notes.txt', 'Example')])
            ->assertClientError();
        $this->assertDatabaseCount('artifacts', 0);
    }

    private function connect(array $abilities = ['*']): User
    {
        $user = User::factory()->create();
        $this->withToken($user->createToken('MCP tests', $abilities)->plainTextToken);

        return $user;
    }

    private function tool(string $name, array $arguments = []): TestResponse
    {
        return $this->rpc('tools/call', compact('name', 'arguments'))->assertOk();
    }

    private function rpc(string $method, array $params = []): TestResponse
    {
        return $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params]);
    }
}
