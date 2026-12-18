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

#[Name('get_skill')]
#[Description('Read the current published Markdown instructions for a workflow.')]
#[IsReadOnly]
class GetSkill extends Tool
{
    public function handle(Request $request): ResponseFactory|Response
    {
        $input = $request->validate([
            'slug' => 'required|string|max:200',
        ]);

        $skill = Skill::published()->where('slug', $input['slug'])->first();
        if (! $skill) {
            return Response::error('Skill not found.');
        }

        return Response::structured($skill->only('slug', 'name', 'description', 'version', 'instructions'));
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->max(200)->description('Skill slug from list_skills.')->required(),
        ];
    }
}
