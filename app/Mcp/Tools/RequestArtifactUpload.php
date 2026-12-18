<?php

namespace App\Mcp\Tools;

use App\Models\Artifact;
use App\Services\ArtifactStore;
use App\Services\ArtifactUpload;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('request_artifact_upload')]
#[Description('Request a one-time URL to upload a specific file the user wants to save privately. Use save_artifact for Markdown text.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
class RequestArtifactUpload extends ArtifactTool
{
    protected bool $writes = true;

    protected function execute(Request $request): ResponseFactory
    {
        $input = $request->validate([
            'title' => 'required|string|max:255',
            'kind' => ['required', 'string', Rule::in(array_keys(Artifact::KINDS))],
        ]);

        return Response::structured([
            'upload_url' => app(ArtifactUpload::class)->issue($request->user(), $input['title'], $input['kind']),
            'method' => 'POST',
            'content_type' => 'multipart/form-data',
            'field' => 'file',
            'expires_in_seconds' => 600,
            'allowed_extensions' => ArtifactStore::EXTENSIONS,
            'max_size_mb' => 25,
            'instructions' => 'Send only the requested file in the file field. Omit authorization headers. Keep this single-use URL private and confirm success from the HTTP response.',
        ]);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->max(255)->required(),
            'kind' => $schema->string()->enum(array_keys(Artifact::KINDS))->required(),
        ];
    }
}
