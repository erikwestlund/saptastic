<?php

namespace App\Http\Controllers;

use App\Models\Skill;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SkillController extends Controller
{
    public function index(Request $request): View
    {
        $skills = Skill::query()
            ->unless($request->user()->is_admin, fn ($query) => $query->published())
            ->orderBy('name')->get();

        return view('skills.index', compact('skills'));
    }

    public function show(Request $request, Skill $skill): View
    {
        abort_unless($skill->is_published || $request->user()->is_admin, 404);

        return view('skills.show', compact('skill'));
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->is_admin, 403);

        return view('skills.form', ['skill' => new Skill]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->is_admin, 403);

        $skill = Skill::create($this->validated($request));

        return to_route('skills.show', $skill)->with('status', 'Skill created.');
    }

    public function edit(Request $request, Skill $skill): View
    {
        abort_unless($request->user()->is_admin, 403);

        return view('skills.form', compact('skill'));
    }

    public function update(Request $request, Skill $skill): RedirectResponse
    {
        abort_unless($request->user()->is_admin, 403);
        $skill->fill($this->validated($request, $skill));
        if ($skill->isDirty()) {
            $skill->version++;
            $skill->save();
        }

        return to_route('skills.show', $skill)->with('status', 'Skill saved.');
    }

    public function destroy(Request $request, Skill $skill): RedirectResponse
    {
        abort_unless($request->user()->is_admin, 403);
        $skill->delete();

        return to_route('skills.index')->with('status', 'Skill deleted.');
    }

    /**
     * @return array{name: string, slug: string, description: string, instructions: string, is_published: bool}
     */
    private function validated(Request $request, ?Skill $skill = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('skills')->ignore($skill)],
            'description' => ['required', 'string', 'max:1000'],
            'instructions' => ['required', 'string', 'max:30000'],
            'is_published' => ['required', 'boolean'],
        ], ['slug.regex' => 'Use lowercase letters, numbers and single hyphens in the skill identifier.']);
    }
}
