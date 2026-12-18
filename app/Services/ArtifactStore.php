<?php

namespace App\Services;

use App\Models\Artifact;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;
use ZipArchive;

class ArtifactStore
{
    public const EXTENSIONS = ['pdf', 'docx', 'txt', 'md', 'csv', 'xlsx', 'png', 'jpg', 'jpeg'];

    private const MIME_TYPES = [
        'pdf' => 'application/pdf',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'txt' => 'text/plain',
        'md' => 'text/markdown',
        'csv' => 'text/csv',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
    ];

    public function save(User $user, string $title, string $kind, string|UploadedFile $body, ?Artifact $artifact = null, ?int $expectedVersion = null, string $source = 'web'): Artifact
    {
        $title = trim($title);
        Validator::make(compact('title', 'kind', 'source'), [
            'title' => ['required', 'string', 'max:255', 'regex:/^[^\x00]+$/u'],
            'kind' => ['required', Rule::in(array_keys(Artifact::KINDS))],
            'source' => ['required', Rule::in(['web', 'mcp'])],
        ])->validate();

        if ($artifact && ($artifact->user_id !== $user->id || ! $artifact->exists)) {
            throw ValidationException::withMessages(['artifact_id' => 'Artifact not found.']);
        }

        $metadata = $this->metadata($body, $artifact?->title ?? $title);
        $disk = config('filesystems.default');
        if ($disk === 'public' || config("filesystems.disks.{$disk}.visibility") === 'public') {
            throw new RuntimeException('Artifacts require private storage.');
        }

        $path = 'artifacts/'.Str::uuid().'.'.pathinfo($metadata['filename'], PATHINFO_EXTENSION);
        $storage = Storage::disk($disk);
        try {
            $saved = is_string($body) ? $storage->put($path, $body) : $storage->putFileAs(dirname($path), $body, basename($path));
            if (! $saved) {
                throw new RuntimeException('Unable to store this artifact.');
            }

            return DB::transaction(function () use ($user, $title, $kind, $artifact, $expectedVersion, $metadata, $disk, $path, $source): Artifact {
                if ($artifact) {
                    $owned = Artifact::whereBelongsTo($user)->whereKey($artifact->id);
                    if (! $expectedVersion || ! (clone $owned)->where('version', $expectedVersion)->increment('version')) {
                        throw ValidationException::withMessages(['expected_version' => 'This draft has changed. Read the latest version before saving again.']);
                    }
                    $record = $owned->firstOrFail();
                } else {
                    $record = Artifact::create(['user_id' => $user->id, 'title' => $title, 'kind' => $kind, 'version' => 1]);
                }

                $version = $record->versions()->create($metadata + [
                    'disk' => $disk,
                    'path' => $path,
                    'source' => $source,
                    'version' => $record->version,
                ]);

                return $record->setRelation('latestVersion', $version);
            });
        } catch (Throwable $exception) {
            $storage->delete($path);
            throw $exception;
        }
    }

    /** @return array{filename:string, mime_type:string, size:int, sha256:string, content:?string} */
    private function metadata(string|UploadedFile $body, string $title): array
    {
        if (is_string($body)) {
            Validator::make(['content' => $body], [
                'content' => ['required', 'string', 'max:200000', 'regex:/^[^\x00]+$/u'],
            ])->validate();
            $extension = 'md';
            $stem = $title;
        } else {
            Validator::make(['file' => $body], [
                'file' => ['required', 'file', 'max:25600', 'extensions:'.implode(',', self::EXTENSIONS)],
            ])->validate();
            $extension = strtolower($body->getClientOriginalExtension());
            $stem = pathinfo($body->getClientOriginalName(), PATHINFO_FILENAME);
            if (! $this->matchesExtension($body, $extension)) {
                throw ValidationException::withMessages(['file' => 'The file contents do not match the extension.']);
            }
        }

        $name = substr(Str::slug($stem), 0, 160) ?: 'artifact';

        return [
            'filename' => $name.'.'.$extension,
            'mime_type' => self::MIME_TYPES[$extension],
            'size' => is_string($body) ? strlen($body) : $body->getSize(),
            'sha256' => is_string($body) ? hash('sha256', $body) : hash_file('sha256', $body->getRealPath()),
            'content' => is_string($body) ? $body : null,
        ];
    }

    private function matchesExtension(UploadedFile $body, string $extension): bool
    {
        $mime = $body->getMimeType();
        if ($mime === self::MIME_TYPES[$extension] || ($mime === 'text/plain' && in_array($extension, ['csv', 'md'], true))) {
            return true;
        }

        if ($mime === 'application/zip' && in_array($extension, ['docx', 'xlsx'], true) && class_exists(ZipArchive::class)) {
            $zip = new ZipArchive;
            if ($zip->open($body->getRealPath(), ZipArchive::RDONLY) === true) {
                $part = $extension === 'docx' ? 'word/document.xml' : 'xl/workbook.xml';
                $valid = $zip->locateName('[Content_Types].xml') !== false && $zip->locateName($part) !== false;
                $zip->close();

                return $valid;
            }
        }

        return false;
    }

    public function delete(Artifact $artifact): void
    {
        DB::transaction(function () use ($artifact): void {
            $record = Artifact::whereKey($artifact->id)->lockForUpdate()->firstOrFail();
            foreach ($record->versions()->get(['disk', 'path']) as $version) {
                if (! Storage::disk($version->disk)->delete($version->path)) {
                    throw new RuntimeException('Unable to remove an artifact file.');
                }
            }
            $record->delete();
        });
    }
}
