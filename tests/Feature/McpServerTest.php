<?php

namespace Tests\Feature;

use App\Models\Guideline;
use App\Models\Publication;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    private function connect(): User
    {
        $user = User::factory()->create();
        $this->withToken($user->createToken('MCP tests')->plainTextToken);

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
