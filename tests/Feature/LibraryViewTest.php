<?php

namespace Tests\Feature;

use App\Models\Artifact;
use App\Models\User;
use App\Services\ArtifactStore;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LibraryViewTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_library_tabs_and_search_only_show_matching_owned_artifacts(): void
    {
        Storage::fake(config('filesystems.default'));
        $this->actingAs($user = User::factory()->create());
        $this->get(route('publications.index'))->assertOk()
            ->assertSee(route('artifacts.index'))->assertSeeText('Add a publication');
        $this->get(route('artifacts.index'))->assertOk()
            ->assertSee(route('publications.index'))->assertSeeText('No artifacts yet');

        $store = app(ArtifactStore::class);
        $match = $store->save($user, 'Survival <analysis>', 'sap', 'Define censoring.');
        $store->save($user, 'Survival protocol', 'protocol', 'Eligibility criteria');
        $store->save($user, 'Primary endpoint', 'sap', 'Blood pressure');
        $store->save(User::factory()->create(), 'Survival in another account', 'sap', 'Private');

        $this->get(route('artifacts.index', ['q' => 'Survival', 'kind' => 'sap']))->assertOk()
            ->assertSee($match->title)->assertDontSee($match->title, false)
            ->assertSee(route('artifacts.show', $match))
            ->assertDontSeeText('Survival protocol')->assertDontSeeText('Primary endpoint')
            ->assertDontSeeText('Survival in another account');
        $this->get(route('artifacts.index', ['kind' => 'report']))->assertOk()
            ->assertSeeText('No artifacts match those filters.');
    }

    public function test_draft_editor_preserves_versions_and_escapes_user_content(): void
    {
        Storage::fake(config('filesystems.default'));
        $this->actingAs(User::factory()->create());
        $this->get(route('artifacts.create'))->assertOk()
            ->assertSee('name="content"', false)->assertSee('name="file"', false)
            ->assertSee('name="kind"', false)->assertDontSee('<x-', false);

        $body = '# Trial </textarea><script>alert(1)</script>';
        $this->post(route('artifacts.store'), [
            'title' => 'New draft', 'kind' => 'sap', 'content' => $body,
        ])->assertSessionHasNoErrors();
        $artifact = Artifact::sole();
        $this->get(route('artifacts.show', $artifact))->assertOk()
            ->assertSee($body)->assertDontSee($body, false)
            ->assertSee('data-copy="artifact-content"', false)
            ->assertSee('name="expected_version" value="1"', false)
            ->assertSeeText('Delete all versions');

        $this->post(route('artifacts.revise', $artifact), [
            'expected_version' => 1,
            'file' => UploadedFile::fake()->createWithContent('analysis.pdf', "%PDF-1.4\nsample"),
        ])->assertSessionHasNoErrors();

        $previous = route('artifacts.show', [$artifact, 'version' => 1]);
        $this->get(route('artifacts.show', $artifact))->assertOk()
            ->assertSeeText('analysis.pdf')->assertSee($previous)
            ->assertSee('name="expected_version" value="2"', false)
            ->assertSeeText('Version history')->assertSeeText('Upload a file')
            ->assertSee(route('artifacts.download', [$artifact, 2]));
        $this->get($previous)->assertOk()
            ->assertSee($body)->assertDontSee($body, false)
            ->assertSeeText('This version is read-only.')
            ->assertSee(route('artifacts.download', [$artifact, 1]))
            ->assertDontSee('name="expected_version"', false);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_conflicted_draft_keeps_the_original_version_and_unsaved_text(bool $pinned): void
    {
        Storage::fake(config('filesystems.default'));
        $this->actingAs($user = User::factory()->create());
        $store = app(ArtifactStore::class);
        $artifact = $store->save($user, 'Recruitment details', 'note', 'Initial note');
        $store->save($user, $artifact->title, $artifact->kind, 'New text from an agent', $artifact, 1, 'mcp');
        $show = route('artifacts.show', $pinned ? [$artifact, 'version' => 1] : $artifact);

        $this->from($show)->post(route('artifacts.revise', $artifact), [
            'expected_version' => 1, 'content' => 'Unsaved browser text',
        ])->assertSessionHasErrors('expected_version');

        $response = $this->get($show)->assertOk()
            ->assertSeeText('Unsaved browser text')->assertSeeText('Copy your changes');

        if ($pinned) {
            $response->assertSeeText('Initial note')->assertSee('data-copy="unsaved-changes"', false);
        } else {
            $response->assertSee('name="expected_version" value="1"', false);
        }
    }
}
