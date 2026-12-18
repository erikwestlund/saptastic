<?php

namespace App\Http\Controllers;

use App\Jobs\ExtractPublication;
use App\Models\Publication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PublicationController extends Controller
{
    public function index(Request $request): View
    {
        $publications = Publication::where('user_id', $request->user()->id)
            ->with('attachment')->latest('id')->simplePaginate(15);

        return view('publications.index', compact('publications'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'authors' => ['nullable', 'string', 'max:3000'],
            'year' => ['nullable', 'integer', 'between:1000,2100'],
            'doi' => ['nullable', 'string', 'max:255'],
            'abstract' => ['nullable', 'string', 'max:20000'],
            'pdf' => ['required', 'file', 'max:25600', 'mimetypes:application/pdf'],
        ]);

        $pdf = $data['pdf'];
        unset($data['pdf']);
        $name = Str::limit($pdf->getClientOriginalName(), 255, '');
        $data['title'] ??= pathinfo($name, PATHINFO_FILENAME) ?: 'Untitled publication';
        $data['user_id'] = $request->user()->id;
        $disk = config('filesystems.default');
        abort_if($disk === 'public', 500);
        $path = $pdf->storeAs('publications', Str::uuid().'.pdf', $disk);
        abort_unless($path, 500);

        try {
            $publication = DB::transaction(function () use ($data, $pdf, $path, $name, $disk): Publication {
                $publication = Publication::create($data);
                $publication->attachment()->create([
                    'disk' => $disk,
                    'path' => $path,
                    'original_filename' => $name,
                    'mime_type' => 'application/pdf',
                    'size' => $pdf->getSize(),
                    'sha256' => hash_file('sha256', $pdf->getRealPath()),
                ]);

                return $publication;
            });
        } catch (Throwable $exception) {
            Storage::disk($disk)->delete($path);
            throw $exception;
        }

        ExtractPublication::dispatch($publication->attachment->id);

        return to_route('publications.show', $publication)->with('status', 'Publication uploaded.');
    }

    public function show(Request $request, Publication $publication): View
    {
        abort_unless($publication->user_id === $request->user()->id, 404);
        $publication->load('attachment')->loadCount('pages');
        $page = $publication->pages()->where('page_number', max(1, min($request->integer('page', 1), $publication->pages_count)))->first();

        return view('publications.show', compact('publication', 'page'));
    }

    public function download(Request $request, Publication $publication): StreamedResponse
    {
        abort_unless($publication->user_id === $request->user()->id, 404);

        return $this->file($publication);
    }

    /** Also available to MCP clients through an expiring signed route. */
    public function file(Publication $publication): StreamedResponse
    {
        $attachment = $publication->attachment;
        abort_unless($attachment && Storage::disk($attachment->disk)->exists($attachment->path), 404);

        return Storage::disk($attachment->disk)->download($attachment->path, 'publication-'.$publication->id.'.pdf', [
            'Cache-Control' => 'private, no-store',
            'Content-Type' => 'application/pdf',
            'Content-Length' => $attachment->size,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Request $request, Publication $publication): RedirectResponse
    {
        abort_unless($publication->user_id === $request->user()->id, 404);
        $attachment = $publication->attachment;
        if ($attachment) {
            abort_unless(Storage::disk($attachment->disk)->delete($attachment->path), 500);
        }
        $publication->delete();

        return to_route('publications.index')->with('status', 'Publication and PDF deleted.');
    }
}
