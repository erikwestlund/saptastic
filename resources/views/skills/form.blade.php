<x-layout :title="$skill->exists ? 'Edit skill' : 'Add skill'">
    <div class="page-head">
        <div>
            <h1>{{ $skill->exists ? 'Edit skill' : 'Add skill' }}</h1>
            <p class="muted">Published skills are available to every user and connected agent.</p>
        </div>
    </div>
    <div class="stack">
        <form class="card stack" method="post" action="{{ $skill->exists ? route('skills.update', $skill) : route('skills.store') }}">
            @csrf
            @if ($skill->exists)
                @method('PUT')
            @endif
            <div class="grid">
                <div>
                    <label for="name">Name</label>
                    <input id="name" name="name" required maxlength="255" value="{{ old('name', $skill->name) }}">
                </div>
                <div>
                    <label for="slug">Skill identifier</label>
                    <input id="slug" name="slug" required maxlength="100" placeholder="review-sap" value="{{ old('slug', $skill->slug) }}">
                </div>
            </div>
            <div>
                <label for="description">Description</label>
                <textarea id="description" name="description" required rows="2" maxlength="1000">{{ old('description', $skill->description) }}</textarea>
            </div>
            <div>
                <label for="instructions">Instructions (Markdown)</label>
                <textarea id="instructions" name="instructions" required rows="14" maxlength="30000">{{ old('instructions', $skill->instructions) }}</textarea>
            </div>
            <div>
                <label for="is_published">Visibility</label>
                <select id="is_published" name="is_published">
                    <option value="0" @selected(!old('is_published', $skill->is_published))>Draft · Administrators only</option>
                    <option value="1" @selected(old('is_published', $skill->is_published))>Published · All users and agents</option>
                </select>
            </div>
            <div class="row">
                <button class="btn" type="submit">Save skill</button>
                <a class="btn secondary" href="{{ $skill->exists ? route('skills.show', $skill) : route('skills.index') }}">Cancel</a>
            </div>
        </form>
        @if ($skill->exists)
            <details>
                <summary>Delete skill</summary>
                <form class="card" method="post" action="{{ route('skills.destroy', $skill) }}">
                    @csrf
                    @method('DELETE')
                    <p>This permanently removes “{{ $skill->name }}” for all users and agents.</p>
                    <button class="btn danger" type="submit">Permanently delete skill</button>
                </form>
            </details>
        @endif
    </div>
</x-layout>
