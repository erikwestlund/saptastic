<x-layout :title="$guideline->exists ? 'Edit guidance' : 'Add guidance'">
    <div class="page-head">
        <div>
            <h1>{{ $guideline->exists ? 'Edit guidance' : 'Add guidance' }}</h1>
            <p class="muted">Your instructions will be available to you and your connected agents.</p>
        </div>
    </div>
    <div class="stack">
        <form class="card stack" method="post" action="{{ $guideline->exists ? route('guidelines.update', $guideline) : route('guidelines.store') }}">
            @csrf
            @if ($guideline->exists)
                @method('PUT')
            @endif
            <div class="grid">
                <div>
                    <label for="title">Title</label>
                    <input id="title" name="title" value="{{ old('title', $guideline->title) }}" required maxlength="255" placeholder="Define visit windows">
                </div>
                <div>
                    <label for="category">Category</label>
                    <input id="category" name="category" value="{{ old('category', $guideline->category) }}" required maxlength="100" placeholder="Outcomes">
                </div>
            </div>
            <div>
                <label for="instructions">Instructions</label>
                <textarea id="instructions" name="instructions" rows="10" required maxlength="20000" aria-describedby="instructions-help" placeholder="Ask which visit to use when several measurements fall within the same window.">{{ old('instructions', $guideline->instructions) }}</textarea>
                <small id="instructions-help" class="muted">Use Markdown for headings, emphasis and lists.</small>
            </div>
            <div class="grid">
                <div>
                    <label for="source">Reference (optional)</label>
                    <input id="source" name="source" value="{{ old('source', $guideline->source) }}" maxlength="255" placeholder="Study protocol, section 5.2">
                </div>
                <div>
                    <label for="source_url">Reference URL (optional)</label>
                    <input id="source_url" name="source_url" type="url" value="{{ old('source_url', $guideline->source_url) }}" maxlength="2048" placeholder="https://">
                </div>
            </div>
            <div class="row">
                <button class="btn" type="submit">Save guidance</button>
                <a class="btn secondary" href="{{ $guideline->exists ? route('guidelines.show', $guideline) : route('guidelines.index') }}">Cancel</a>
            </div>
        </form>
        @if ($guideline->exists)
            <details>
                <summary>Delete guidance</summary>
                <form class="card" method="post" action="{{ route('guidelines.destroy', $guideline) }}">
                    @csrf
                    @method('DELETE')
                    <p>This permanently removes “{{ $guideline->title }}” from your library.</p>
                    <button class="btn danger" type="submit">Permanently delete guidance</button>
                </form>
            </details>
        @endif
    </div>
</x-layout>
