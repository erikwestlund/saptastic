<?php

namespace App\Mcp\Tools;

use App\Models\Skill;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_skills')]
#[Description('Discover published workflows for planning and reviewing randomized trials. Use get_skill with the returned slug.')]
#[IsReadOnly]
class ListSkills extends Tool
{
    public function handle(Request $request): ResponseFactory
    {
        $input = $request->validate([
            'page' => 'sometimes|integer|min:1',
        ]);

        $results = Skill::published()->orderBy('slug')->simplePaginate(25, ['slug', 'name', 'description', 'version'], page: $input['page'] ?? 1);

        return Response::structured([
            'skills' => $results->items(),
            'next_page' => $results->hasMorePages() ? $results->currentPage() + 1 : null,
        ]);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'page' => $schema->integer()->min(1)->description('Result page starting from 1.'),
        ];
    }
}
