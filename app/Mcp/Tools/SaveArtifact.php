<?php

namespace App\Mcp\Tools;

use App\Models\Artifact;
use App\Services\ArtifactStore;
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

#[Name('save_artifact')]
#[Description('Save a private Markdown draft when the user asks. For revisions, pass the existing id, title and kind and the version you read as expected_version. Prior revisions are preserved.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
class SaveArtifact extends ArtifactTool
{
    protected bool $writes = true;

    protected function execute(Request $request): ResponseFactory|Response
    {
        $input = $request->validate([
            'title' => 'required|string|max:255',
            'kind' => ['required', 'string', Rule::in(array_keys(Artifact::KINDS))],
            'content' => 'required|string|max:200000',
            'id' => 'required_with:expected_version|integer|min:1',
            'expected_version' => 'required_with:id|integer|min:1',
        ]);

        $artifact = null;
        if (isset($input['id'])) {
            $artifact = Artifact::whereBelongsTo($request->user())->find($input['id']);
            if (! $artifact) {
                return Response::error('Artifact not found.');
            }
            if ($artifact->title !== $input['title'] || $artifact->kind !== $input['kind']) {
                return Response::error('Use the existing title and kind to save a revision.');
            }
        }

        $saved = app(ArtifactStore::class)->save(
            $request->user(),
            $input['title'],
            $input['kind'],
            $input['content'],
            $artifact,
            $input['expected_version'] ?? null,
            source: 'mcp',
        );

        return Response::structured([
            ...$saved->only('id', 'title', 'kind', 'version'),
            'url' => route('artifacts.show', $saved),
        ]);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->max(255)->required(),
            'kind' => $schema->string()->enum(array_keys(Artifact::KINDS))->required(),
            'content' => $schema->string()->max(200000)->description('Complete Markdown draft, including unchanged sections.')->required(),
            'id' => $schema->integer()->min(1)->description('Existing artifact ID for a revision. Omit for new drafts.'),
            'expected_version' => $schema->integer()->min(1)->description('Required with id. If stale, read the current revision and reconcile edits first.'),
        ];
    }
}
