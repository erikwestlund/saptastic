<?php

namespace Tests\Feature;

use App\Models\Artifact;
use App\Models\User;
use App\Services\ArtifactStore;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ArtifactStoreTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_revisions_preserve_history_and_deletion_cleans_up_private_files_across_disks(): void
    {
        config(['filesystems.default' => 'local']);
        $local = Storage::fake('local');
        $user = User::factory()->create();
        $store = new ArtifactStore;
        $draft = "# Trial plan\n\nOutcomes – week 12";
        $artifact = $store->save($user, 'Trial plan', 'sap', $draft, source: 'mcp');
        $this->assertTrue($artifact->user->is($user));
        $original = $artifact->latestVersion;
        $this->assertSame('trial-plan.md', $original->filename);
        $this->assertSame('text/markdown', $original->mime_type);
        $this->assertSame(strlen($draft), $original->size);
        $this->assertSame(hash('sha256', $draft), $original->sha256);
        $this->assertSame($draft, $local->get($original->path));

        config(['filesystems.default' => 's3']);
        $s3 = Storage::fake('s3');
        $pdf = "%PDF-1.7\n%Example";
        $upload = UploadedFile::fake()->createWithContent('../../Final plan.PDF', $pdf);
        $store->save($user, 'Updated', 'other', $upload, $artifact, 1);
        $latest = Artifact::with('latestVersion')->sole();
        $this->assertSame('Trial plan', $latest->title);
        $this->assertSame('sap', $latest->kind);
        $this->assertSame(2, $latest->version);
        $this->assertSame(['mcp', 'web'], $latest->versions()->orderBy('version')->pluck('source')->all());
        $this->assertSame($draft, $original->fresh()->content);
        $revision = $latest->latestVersion;
        $this->assertSame(2, $revision->version);
        $this->assertNull($revision->content);
        $this->assertSame('final-plan.pdf', $revision->filename);
        $this->assertSame('application/pdf', $revision->mime_type);
        $this->assertSame($pdf, $s3->get($revision->path));
        $this->assertSame(hash('sha256', $pdf), $revision->sha256);

        $store->delete($latest);
        $this->assertModelMissing($latest);
        $this->assertDatabaseCount('artifact_versions', 0);
        $local->assertMissing($original->path);
        $s3->assertMissing($revision->path);
    }

    public function test_missing_or_stale_version_and_cross_user_writes_leave_no_extra_files(): void
    {
        $disk = Storage::fake(config('filesystems.default'));
        $store = new ArtifactStore;
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $first = $store->save($owner, 'Plan', 'sap', 'Initial');
        $store->save($owner, 'Plan', 'sap', 'Revised', $first, 1);
        foreach ([[$owner, 1], [$owner, null], [$other, 2]] as [$user, $expected]) {
            try {
                $store->save($user, 'Plan', 'sap', 'Overwrite', $first, $expected);
                $this->fail('An invalid revision was accepted.');
            } catch (ValidationException $error) {
                $this->assertArrayHasKey($user === $owner ? 'expected_version' : 'artifact_id', $error->errors());
            }
        }
        $this->assertCount(2, $disk->allFiles());
        $this->assertSame(2, $first->fresh()->version);
        $this->assertSame('Revised', $first->fresh()->latestVersion->content);
        $this->assertDatabaseCount('artifact_versions', 2);
    }

    public function test_invalid_drafts_and_uploads_never_reach_storage(): void
    {
        $disk = Storage::fake(config('filesystems.default'));
        $store = new ArtifactStore;
        $user = User::factory()->create();
        foreach ([
            ['Plan', 'sap', '  ', 'content'],
            ['Plan', 'sap', str_repeat('a', 200001), 'content'],
            ['', 'sap', 'Draft', 'title'],
            ['Plan', 'bad', 'Draft', 'kind'],
            ['Plan', 'sap', UploadedFile::fake()->create('bad.html', 1), 'file'],
            ['Plan', 'sap', UploadedFile::fake()->create('bad.pdf', 1, 'text/html'), 'file'],
            ['Plan', 'sap', UploadedFile::fake()->create('too-big.pdf', 25601), 'file'],
        ] as [$title, $kind, $body, $key]) {
            try {
                $store->save($user, $title, $kind, $body);
                $this->fail('Invalid input was accepted.');
            } catch (ValidationException $error) {
                $this->assertArrayHasKey($key, $error->errors());
            }
        }
        $this->assertSame([], $disk->allFiles());
        $this->assertDatabaseCount('artifacts', 0);
    }
}
