<?php

namespace Tests\Feature;

use App\Models\Skill;
use App\Models\User;
use Database\Seeders\SkillSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SkillTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_only_view_published_skills(): void
    {
        $this->get(route('skills.index'))->assertRedirectToRoute('login');
        $this->seed(SkillSeeder::class);
        $published = Skill::firstOrFail();
        $draft = Skill::factory()->create(['is_published' => false]);
        $this->actingAs(User::factory()->create());

        $this->get(route('skills.index'))->assertOk()->assertSeeText($published->name)
            ->assertDontSeeText($draft->name)->assertDontSeeText('Add skill');
        $this->get(route('skills.show', $published))->assertOk()->assertSeeText($published->slug)->assertDontSeeText('Edit skill');
        $this->get(route('skills.show', $draft))->assertNotFound();
        $this->get(route('skills.create'))->assertForbidden();
        $this->post(route('skills.store'))->assertForbidden();
        $this->get(route('skills.edit', $published))->assertForbidden();
        $this->put(route('skills.update', $published))->assertForbidden();
        $this->delete(route('skills.destroy', $published))->assertForbidden();
        $this->assertModelExists($published);
    }

    public function test_admins_can_save_drafts_publish_and_delete_skills(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('skills.create'))->assertOk()->assertSeeText('Save skill');
        $data = Skill::factory()->make(['is_published' => false])->toArray();
        $this->post(route('skills.store'), $data)->assertRedirectToRoute('skills.show', Skill::sole());
        $draft = Skill::sole();
        $this->assertDatabaseHas('skills', $data + ['version' => 1]);
        $this->get(route('skills.index'))->assertOk()->assertSeeText($draft->name);
        $this->get(route('skills.show', $draft))->assertOk()->assertSeeText('Draft');
        $this->get(route('skills.edit', $draft))->assertOk()->assertSee($draft->instructions);

        $data['is_published'] = true;
        $this->put(route('skills.update', $draft), $data)->assertRedirectToRoute('skills.show', $draft);
        $this->assertDatabaseHas('skills', $data + ['version' => 2]);
        $this->delete(route('skills.destroy', $draft))->assertRedirectToRoute('skills.index');
        $this->assertModelMissing($draft);
    }

    public function test_duplicate_slugs_and_invalid_skills_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $skill = Skill::factory()->create();
        $this->post(route('skills.store'), ['slug' => $skill->slug])->assertInvalid(['slug', 'name', 'description', 'instructions', 'is_published']);
        $this->put(route('skills.update', $skill), ['slug' => '../forbidden'])->assertInvalid(['slug']);
        $this->assertDatabaseCount('skills', 1);
    }

    public function test_seeding_preserves_existing_skills(): void
    {
        $skill = Skill::factory()->create(['slug' => 'randomized-trial-sap', 'is_published' => false]);
        $this->seed(SkillSeeder::class);
        $this->assertDatabaseHas('skills', ['id' => $skill->id, 'name' => $skill->name, 'is_published' => false]);
        $this->assertDatabaseCount('skills', 2);
    }
}
