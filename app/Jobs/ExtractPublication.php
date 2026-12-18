<?php

namespace App\Jobs;

use App\Models\Attachment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ExtractPublication implements ShouldQueue
{
    use Queueable;

    public const MAX_PAGES = 150;

    public int $tries = 2;

    public int $timeout = 75;

    public function __construct(public int $attachmentId, public int $page = 1) {}

    /** Reuse the same private temporary file for a bounded batch of pages. */
    public function handle(): void
    {
        $attachment = Attachment::find($this->attachmentId);
        if (! $attachment) {
            return;
        }

        $started = microtime(true);
        $temporary = tmpfile();
        $source = Storage::disk($attachment->disk)->readStream($attachment->path);
        if (! $temporary || ! $source) {
            throw new RuntimeException('Unable to open the publication.');
        }

        try {
            if (stream_copy_to_stream($source, $temporary) !== (int) $attachment->size) {
                throw new RuntimeException('Incomplete PDF download.');
            }
            $this->extract($attachment, stream_get_meta_data($temporary)['uri'], $started);
        } finally {
            fclose($source);
            fclose($temporary);
        }
    }

    private function extract(Attachment $attachment, string $file, float $started): void
    {
        if ($this->page === 1) {
            $info = Process::timeout(10)->run(['pdfinfo', $file]);
            if ($info->failed() || ! preg_match('/^Pages:\s+([1-9]\d*)/m', $info->output(), $match)) {
                $attachment->update(['extraction_status' => 'failed']);

                return;
            }
            $attachment->update(['page_count' => (int) $match[1], 'extraction_status' => 'processing']);
        }

        $publication = $attachment->publication;
        if (! $publication) {
            return;
        }

        $limit = min($attachment->page_count, self::MAX_PAGES);
        for ($number = $this->page; $number <= $limit; $number++) {
            $publication->pages()->updateOrCreate(['page_number' => $number], $this->readPage($file, (string) $number));

            if ($number < $limit && microtime(true) - $started >= 15) {
                self::dispatch($attachment->id, $number + 1);

                return;
            }
        }

        $status = $limit === $attachment->page_count ? 'ready' : 'partial';
        $attachment->update(['extraction_status' => $publication->pages()->where('content', '!=', '')->exists() ? $status : 'failed']);
    }

    /** @return array{content:string, ocr:bool} */
    private function readPage(string $file, string $page): array
    {
        $text = Process::timeout(12)->run(['pdftotext', '-f', $page, '-l', $page, '-nopgbrk', $file, '-']);
        $content = trim(str_replace("\0", '', $text->output()));
        $ocr = false;

        if (mb_strlen($content) < 40) {
            $image = Process::timeout(15)->run(['pdftoppm', '-f', $page, '-l', $page, '-singlefile', '-gray', '-scale-to', '1900', $file])->throw();
            $scan = Process::timeout(25)->input($image->output())->run(['tesseract', 'stdin', 'stdout'])->throw();
            if (mb_strlen(trim($scan->output())) > mb_strlen($content)) {
                $ocr = true;
                $content = trim($scan->output());
            }
        }

        if (strlen($content) > 250000) {
            throw new RuntimeException('Page exceeds the extraction limit.');
        }

        return compact('content', 'ocr');
    }

    public function failed(?Throwable $exception): void
    {
        $attachment = Attachment::find($this->attachmentId);
        $attachment?->update([
            'extraction_status' => $attachment->publication?->pages()->exists() ? 'partial' : 'failed',
        ]);
    }
}
