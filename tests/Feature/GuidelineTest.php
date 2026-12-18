<?php

namespace Tests\Feature;

use App\Models\Guideline;
use App\Models\User;
use Database\Seeders\GuidelineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuidelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_guidance_is_account_scoped_and_examples_are_read_only(): void
    {
        $this->get(route('guidelines.index'))->assertRedirectToRoute('login');
        $this->seed(GuidelineSeeder::class);
        $this->seed(GuidelineSeeder::class);
        $this->assertDatabaseCount('guidelines', 5);
        $example = Guideline::firstOrFail();
        $private = Guideline::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->get(route('guidelines.index'))->assertOk()->assertSeeText($example->title)->assertDontSeeText($private->title);
        $this->get(route('guidelines.show', $example))->assertOk()->assertSee($example->source_url)->assertDontSeeText('Edit guidance');
        $this->get(route('guidelines.show', $private))->assertNotFound();
        foreach ([$example, $private] as $item) {
            $this->get(route('guidelines.edit', $item))->assertNotFound();
            $this->put(route('guidelines.update', $item))->assertNotFound();
            $this->delete(route('guidelines.destroy', $item))->assertNotFound();
            $this->assertModelExists($item);
        }
    }

    public function test_personal_guidance_is_versioned_and_markdown_is_safe(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->get(route('guidelines.create'))->assertOk()->assertSee('Save guidance')->assertDontSee('<x-', false);
        $data = [
            'title' => 'Visit windows',
            'category' => 'Endpoints',
            'instructions' => '**Check baseline** <script>alert(1)</script> [link](javascript:alert(1))',
            'source' => 'Protocol',
            'source_url' => 'https://example.org/protocol',
        ];
        $this->post(route('guidelines.store'), $data + ['user_id' => null, 'version' => 55])
            ->assertRedirectToRoute('guidelines.show', Guideline::sole());
        $guide = Guideline::sole();
        $this->assertDatabaseHas('guidelines', $data + ['user_id' => $user->id, 'version' => 1]);
        $this->get(route('guidelines.show', $guide))->assertOk()
            ->assertSee('<strong>Check baseline</strong>', false)
            ->assertDontSee('<script>alert', false)->assertDontSee('javascript:', false);
        $this->get(route('guidelines.edit', $guide))->assertOk()->assertSee($data['source_url']);
        $data['instructions'] = 'Check baseline dates.';
        $this->put(route('guidelines.update', $guide), $data)->assertRedirectToRoute('guidelines.show', $guide);
        $this->assertDatabaseHas('guidelines', $data + ['version' => 2]);
        $this->delete(route('guidelines.destroy', $guide))->assertRedirectToRoute('guidelines.index');
        $this->assertModelMissing($guide);
    }

    public function test_guidance_requires_content_and_rejects_executable_source_urls(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('guidelines.store'), ['source_url' => 'javascript:alert(1)'])
            ->assertInvalid(['title', 'instructions', 'category', 'source_url']);
        $this->assertDatabaseCount('guidelines', 0);
    }
}
