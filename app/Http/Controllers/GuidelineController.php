<?php

namespace App\Http\Controllers;

use App\Models\Guideline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuidelineController extends Controller
{
    public function index(Request $request): View
    {
        $guidelines = Guideline::visibleTo($request->user())
            ->orderByDesc('user_id')
            ->orderBy('id')
            ->get();

        return view('guidelines.index', compact('guidelines'));
    }

    public function show(Request $request, Guideline $guideline): View
    {
        abort_if($guideline->user_id !== null && ! $guideline->ownedBy($request->user()), 404);

        return view('guidelines.show', compact('guideline'));
    }

    public function create(): View
    {
        return view('guidelines.form', ['guideline' => new Guideline]);
    }

    public function store(Request $request): RedirectResponse
    {
        $guideline = Guideline::create($this->validated($request) + ['user_id' => $request->user()->id]);

        return to_route('guidelines.show', $guideline)->with('status', 'Guidance added to your library.');
    }

    public function edit(Request $request, Guideline $guideline): View
    {
        abort_unless($guideline->ownedBy($request->user()), 404);

        return view('guidelines.form', compact('guideline'));
    }

    public function update(Request $request, Guideline $guideline): RedirectResponse
    {
        abort_unless($guideline->ownedBy($request->user()), 404);
        $guideline->fill($this->validated($request));
        if ($guideline->isDirty()) {
            $guideline->version++;
            $guideline->save();
        }

        return to_route('guidelines.show', $guideline)->with('status', 'Guidance saved.');
    }

    public function destroy(Request $request, Guideline $guideline): RedirectResponse
    {
        abort_unless($guideline->ownedBy($request->user()), 404);
        $guideline->delete();

        return to_route('guidelines.index')->with('status', 'Guidance deleted.');
    }

    /**
     * @return array{title: string, category: string, instructions: string, source?: ?string, source_url?: ?string}
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'instructions' => ['required', 'string', 'max:20000'],
            'source' => ['nullable', 'string', 'max:255'],
            'source_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
        ]);
    }
}
