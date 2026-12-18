<?php

namespace App\Mcp\Tools;

use App\Models\Guideline;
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

#[Name('list_guidelines')]
#[Description('List example and personal guidelines. Optionally filter by title, category, source or instructions. Use get_guideline for full details.')]
#[IsReadOnly]
class ListGuidelines extends Tool
{
    public function handle(Request $request): ResponseFactory
    {
        $input = $request->validate([
            'query' => 'sometimes|required|string|max:200',
            'page' => 'sometimes|integer|min:1',
        ]);

        $guidelines = Guideline::visibleTo($request->user());
        if (isset($input['query'])) {
            $match = '%'.$input['query'].'%';
            $guidelines->where(fn (Builder $query) => $query->whereLike('title', $match)
                ->orWhereLike('category', $match)->orWhereLike('source', $match)->orWhereLike('instructions', $match));
        }

        $results = $guidelines->orderBy('id')->simplePaginate(25, page: $input['page'] ?? 1);

        return Response::structured([
            'guidelines' => $results->getCollection()->map(fn (Guideline $guide) => [
                ...$guide->only('id', 'title', 'category', 'version', 'source'),
                'example' => $guide->user_id === null,
            ])->all(),
            'next_page' => $results->hasMorePages() ? $results->currentPage() + 1 : null,
        ]);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->max(200)->description('Search text.'),
            'page' => $schema->integer()->min(1)->description('Result page starting from 1.'),
        ];
    }
}
