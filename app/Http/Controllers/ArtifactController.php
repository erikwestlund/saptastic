<?php

namespace App\Http\Controllers;

use App\Models\Artifact;
use App\Services\ArtifactStore;
use App\Services\ArtifactUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArtifactController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => 'nullable|string|max:200', 'kind' => ['nullable', Rule::in(array_keys(Artifact::KINDS))]]);
        $query = Artifact::whereBelongsTo($request->user())->with('latestVersion');
        if (filled($filters['kind'] ?? null)) {
            $query->where('kind', $filters['kind']);
        }
        if (filled($filters['q'] ?? null)) {
            $query->whereLike('title', '%'.$filters['q'].'%');
        }
        $artifacts = $query->latest('updated_at')->latest('id')->simplePaginate(20)->withQueryString();

        return view('artifacts.index', compact('artifacts'));
    }

    public function create(): View
    {
        return view('artifacts.create');
    }

    public function store(Request $request, ArtifactStore $store): RedirectResponse
    {
        $data = $request->validate(['title' => 'required|string|max:255', 'kind' => ['required', Rule::in(array_keys(Artifact::KINDS))]]);
        $artifact = $store->save($request->user(), $data['title'], $data['kind'], $this->body($request));

        return to_route('artifacts.show', $artifact)->with('status', 'Artifact saved.');
    }

    public function show(Request $request, Artifact $artifact): View
    {
        $this->authorizeOwner($request, $artifact);
        $versions = $artifact->versions()->latest('version')->get(['id', 'version', 'filename', 'size', 'mime_type', 'source', 'created_at', 'sha256']);
        $version = $artifact->versions()->where('version', $request->integer('version', $artifact->version))->firstOrFail();

        return view('artifacts.show', compact('artifact', 'version', 'versions'));
    }

    public function revise(Request $request, Artifact $artifact, ArtifactStore $store): RedirectResponse
    {
        $this->authorizeOwner($request, $artifact);
        $data = $request->validate(['expected_version' => 'required|integer|min:1']);
        $store->save($request->user(), $artifact->title, $artifact->kind, $this->body($request), $artifact, (int) $data['expected_version']);

        return to_route('artifacts.show', $artifact)->with('status', 'New version saved.');
    }

    private function body(Request $request): string|UploadedFile
    {
        $data = $request->validate([
            'file' => ['nullable', 'required_without:content', 'prohibits:content', 'file', 'max:25600'],
            'content' => ['nullable', 'required_without:file', 'string', 'max:200000'],
        ]);

        return $data['file'] ?? $data['content'];
    }

    private function authorizeOwner(Request $request, Artifact $artifact): void
    {
        abort_unless($request->user()->id === $artifact->user_id, 404);
    }

    public function download(Request $request, Artifact $artifact, int $version): StreamedResponse
    {
        $this->authorizeOwner($request, $artifact);

        return $this->file($artifact, $version);
    }

    /** The agent route requires an expiring signature for this exact version. */
    public function file(Artifact $artifact, int $version): StreamedResponse
    {
        $revision = $artifact->versions()->where('version', $version)->firstOrFail();
        $disk = Storage::disk($revision->disk);
        abort_unless($disk->exists($revision->path), 404);

        return $disk->download($revision->path, $revision->filename, [
            'Content-Type' => 'application/octet-stream',
            'Content-Length' => $revision->size,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function upload(Request $request, string $ticket, ArtifactUpload $uploads): JsonResponse
    {
        $data = $request->validate(['file' => 'required|file|max:25600']);
        $artifact = $uploads->redeem($ticket, $data['file']);

        return response()->json([
            ...$artifact->only('id', 'title', 'version', 'kind'),
            'url' => route('artifacts.show', $artifact),
        ], 201, ['Cache-Control' => 'no-store']);
    }

    public function destroy(Request $request, Artifact $artifact, ArtifactStore $store): RedirectResponse
    {
        $this->authorizeOwner($request,$artifact);
        $store->delete($artifact);

        return to_route('artifacts.index')->with('status','Artifact and all versions deleted.');
    }
}
