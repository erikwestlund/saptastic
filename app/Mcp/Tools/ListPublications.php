<?php

namespace App\Mcp\Tools;

use App\Models\Publication;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_publications')]
#[Description('List your papers by newest first, including PDF extraction status. Optionally filter metadata. Use search_publications for page text.')]
#[IsReadOnly]
class ListPublications extends Tool
{
    public function handle(Request $request): ResponseFactory
    {
        $input = $request->validate([
            'query' => 'sometimes|required|string|max:200',
            'page' => 'sometimes|integer|min:1',
        ]);

        $publications = Publication::whereBelongsTo($request->user())->with('attachment');
        if (isset($input['query'])) {
            $match = '%'.$input['query'].'%';
            $publications->where(fn (Builder $query) => $query->whereLike('title', $match)
                ->orWhereLike('authors', $match)->orWhereLike('doi', $match)->orWhereLike('abstract', $match));
        }

        $results = $publications->orderByDesc('id')->simplePaginate(20, page: $input['page'] ?? 1);

        return Response::structured([
            'publications' => $results->getCollection()->map(fn (Publication $paper) => [
                ...$paper->only('id', 'title', 'authors', 'year', 'doi', 'created_at'),
                'extraction_status' => $paper->attachment?->extraction_status,
                'page_count' => $paper->attachment?->page_count,
            ])->all(),
            'next_page' => $results->hasMorePages() ? $results->currentPage() + 1 : null,
        ]);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->max(200)->description('Title, author, DOI or abstract text.'),
            'page' => $schema->integer()->min(1)->description('Result page starting from 1.'),
        ];
    }
}
