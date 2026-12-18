<?php

namespace Tests\Feature;

use App\Jobs\ExtractPublication;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PublicationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_uploaded_pdf_is_private_except_for_short_lived_links_and_removed_with_the_publication(): void
    {
        $this->freezeTime();
        Queue::fake([ExtractPublication::class]);
        config(['filesystems.default' => 's3']);
        $storage = Storage::fake('s3');
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $body = "%PDF-1.4\nexample";
        $this->get(route('publications.index'))->assertRedirectToRoute('login');
        $response = $this->actingAs($owner)->post(route('publications.store'), [
            'pdf' => UploadedFile::fake()->createWithContent('article.pdf', $body),
            'title' => 'Journal <script>bad()</script>',
            'year' => 2024,
            'user_id' => $stranger->id,
        ]);
        $response->assertSessionHasNoErrors();
        $paper = Publication::sole();
        $response->assertRedirectToRoute('publications.show', $paper);
        $this->assertSame($owner->id, $paper->user_id);
        $file = $paper->attachment;
        $this->assertSame('s3', $file->disk);
        $this->assertSame(hash('sha256', $body), $file->sha256);
        $this->assertSame($body, $storage->get($file->path));
        Queue::assertPushed(ExtractPublication::class, fn (ExtractPublication $job) => $job->attachmentId === $file->id);
        $this->get(route('publications.index'))->assertOk()->assertSee($paper->title)->assertDontSee($paper->title, false);
        $this->get(route('publications.show', $paper))->assertOk()->assertSee('Queued');
        $this->get(route('publications.download', $paper))->assertDownload()->assertStreamedContent($body);

        $this->actingAs($stranger)->get(route('publications.index'))->assertDontSee($paper->title);
        $this->get(route('publications.show', $paper))->assertNotFound();
        $this->get(route('publications.download', $paper))->assertNotFound();
        $this->delete(route('publications.destroy', $paper))->assertNotFound();
        $this->get(route('publications.file', $paper))->assertForbidden();
        $link = URL::temporarySignedRoute('publications.file', now()->addMinutes(5), ['publication' => $paper]);
        $this->get($link)->assertDownload()->assertStreamedContent($body);
        $this->travel(6)->minutes();
        $this->get($link)->assertForbidden();

        $this->actingAs($owner)->delete(route('publications.destroy', $paper))->assertRedirectToRoute('publications.index');
        $storage->assertMissing($file->path);
        $this->assertModelMissing($paper);
        $this->assertModelMissing($file);
    }

    public function test_non_pdf_and_oversized_uploads_are_rejected(): void
    {
        Storage::fake(config('filesystems.default'));
        $this->actingAs(User::factory()->create());
        foreach ([UploadedFile::fake()->create('test.pdf', 25601), UploadedFile::fake()->create('test.pdf', 1, 'text/plain')] as $invalid) {
            $this->post(route('publications.store'), ['pdf' => $invalid])->assertSessionHasErrors('pdf');
        }
        $this->assertDatabaseCount('publications', 0);
    }

    public function test_extraction_preserves_page_numbers_and_uses_ocr_for_scanned_pages(): void
    {
        Storage::fake(config('filesystems.default'));
        $text = 'This is a text layer on the first page of an article.';
        Process::fake([
            '*pdfinfo*' => "Pages:  2\n",
            "*pdftotext*'-f' '1'*" => $text,
            "*pdftotext*'-f' '2'*" => '',
            '*pdftoppm*' => 'image',
            '*tesseract*' => 'OCR result',
        ]);
        Process::preventStrayProcesses();

        $this->actingAs(User::factory()->create())->post(route('publications.store'), [
            'pdf' => UploadedFile::fake()->createWithContent('Trial report.pdf', "%PDF-1.5\nexample"),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $paper = Publication::sole();
        $this->assertSame('Trial report', $paper->title);
        $this->assertSame('ready', $paper->attachment->extraction_status);
        $this->assertSame([1 => $text, 2 => 'OCR result'], $paper->pages()->orderBy('page_number')->pluck('content', 'page_number')->all());
        $this->get(route('publications.show', [$paper, 'page' => 2]))->assertOk()->assertSee('OCR result')->assertDontSee($text);
    }

    public function test_unreadable_pdf_remains_downloadable_with_failure_status(): void
    {
        Storage::fake(config('filesystems.default'));
        Process::fake(['*pdfinfo*' => Process::result(exitCode: 1)]);
        $this->actingAs(User::factory()->create())->post(route('publications.store'), [
            'pdf' => UploadedFile::fake()->createWithContent('broken.pdf', "%PDF-1.5\nbroken"),
        ])->assertSessionHasNoErrors()->assertRedirect();
        $paper = Publication::sole();
        $this->assertSame('failed', $paper->attachment->extraction_status);
        $this->get(route('publications.download', $paper))->assertDownload();
    }
}
