<?php

namespace App\Mcp\Tools;

use App\Models\Publication;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Facades\URL;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_publication_file')]
#[Description('Create a private 5-minute download link to the original PDF. Anyone with the link can download it until expiry. Use only when the user requests the original file.')]
#[IsReadOnly]
class GetPublicationFile extends Tool
{
    public function handle(Request $request): ResponseFactory|Response
    {
        $input = $request->validate([
            'id' => 'required|integer|min:1',
        ]);

        $paper = Publication::whereBelongsTo($request->user())->with('attachment')->find($input['id']);
        if (! $paper?->attachment) {
            return Response::error('Publication not found.');
        }

        $expires = now()->addMinutes(5);
        $url = URL::temporarySignedRoute('publications.file', $expires, ['publication' => $paper]);

        return Response::structured([
            'id' => $paper->id,
            'title' => $paper->title,
            'url' => $url,
            'expires_at' => $expires->toIso8601String(),
            'sha256' => $paper->attachment->sha256,
        ]);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->min(1)->description('Publication ID from list_publications.')->required(),
        ];
    }
}
