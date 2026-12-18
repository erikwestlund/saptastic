<?php

namespace App\Mcp\Tools;

use App\Models\Guideline;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_guideline')]
#[Description('Read a guideline with Markdown instructions, source and version for citation.')]
#[IsReadOnly]
class GetGuideline extends Tool
{
    public function handle(Request $request): ResponseFactory|Response
    {
        $input = $request->validate([
            'id' => 'required|integer|min:1',
        ]);

        $guide = Guideline::visibleTo($request->user())->find($input['id']);
        if (! $guide) {
            return Response::error('Guideline not found.');
        }

        return Response::structured([
            ...$guide->only('id', 'title', 'category', 'instructions', 'source', 'source_url', 'version'),
            'example' => $guide->user_id === null,
        ]);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->min(1)->description('Guideline ID from list_guidelines.')->required(),
        ];
    }
}
