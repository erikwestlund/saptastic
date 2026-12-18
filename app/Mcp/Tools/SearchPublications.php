<?php

namespace App\Mcp\Tools;

use App\Models\PublicationPage;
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

#[Name('search_publications')]
#[Description('Find a phrase in extracted text across your papers or one publication. Use read_publication for the full page.')]
#[IsReadOnly]
class SearchPublications extends Tool
{
    public function handle(Request $request): ResponseFactory
    {
        $input = $request->validate([
            'query' => 'required|string|max:200',
            'id' => 'sometimes|integer|min:1',
            'page' => 'sometimes|integer|min:1',
        ]);

        $phrase = trim($input['query']);
        $pattern = '%'.strtr($phrase, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $results = PublicationPage::whereHas('publication', fn (Builder $papers) => $papers->whereBelongsTo($request->user()))
            ->with('publication:id,title')
            ->when(isset($input['id']), fn (Builder $pages) => $pages->where('publication_id', $input['id']))
            ->whereRaw("lower(content) like lower(?) escape '!'", [$pattern])
            ->orderByDesc('publication_id')
            ->orderBy('page_number')
            ->simplePaginate(15, page: $input['page'] ?? 1);

        return Response::structured([
            'matches' => $results->getCollection()->map(fn (PublicationPage $page) => [
                'id' => $page->publication_id,
                'title' => $page->publication->title,
                'page' => $page->page_number,
                'excerpt' => mb_substr($page->content, max(0, mb_stripos($page->content, $phrase) - 150), 500),
            ])->all(),
            'next_page' => $results->hasMorePages() ? $results->currentPage() + 1 : null,
        ]);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->max(200)->description('Literal phrase in the PDF.')->required(),
            'id' => $schema->integer()->min(1)->description('Optional publication ID.'),
            'page' => $schema->integer()->min(1)->description('Result page starting from 1.'),
        ];
    }
}
