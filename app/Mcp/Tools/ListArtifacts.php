<?php

namespace App\Mcp\Tools;

use App\Models\Artifact;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_artifacts')]
#[Description('List your saved drafts and files, most recently updated first. Filter by title and use read_artifact to inspect a version.')]
#[IsReadOnly]
class ListArtifacts extends ArtifactTool
{
    protected function execute(Request $request): ResponseFactory
    {
        $input = $request->validate([
            'query' => 'sometimes|required|string|max:200',
            'page' => 'sometimes|integer|min:1',
        ]);

        $artifacts = Artifact::whereBelongsTo($request->user());
        if (isset($input['query'])) {
            $artifacts->whereLike('title', '%'.$input['query'].'%');
        }
        $results = $artifacts->latest('updated_at')->orderByDesc('id')->simplePaginate(20, page: $input['page'] ?? 1);

        return Response::structured([
            'artifacts' => $results->getCollection()->map(fn (Artifact $artifact) => [
                ...$artifact->only('id', 'title', 'kind', 'version', 'updated_at'),
                'url' => route('artifacts.show', $artifact),
            ])->all(),
            'next_page' => $results->hasMorePages() ? $results->currentPage() + 1 : null,
        ]);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->max(200)->description('Text in the title.'),
            'page' => $schema->integer()->min(1)->description('Result page starting from 1.'),
        ];
    }
}
