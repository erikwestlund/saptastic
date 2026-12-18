<x-layout :title="$skill->name">
    <div class="page-head">
        <div>
            <a href="{{ route('skills.index') }}">← Skills</a>
            <h1>{{ $skill->name }}</h1>
            <div class="row">
                <span class="badge">{{ $skill->is_published ? 'Published' : 'Draft' }}</span>
                <span class="muted">Version {{ $skill->version }}</span>
                <code>{{ $skill->slug }}</code>
            </div>
        </div>
        @if (auth()->user()->is_admin)
            <a class="btn" href="{{ route('skills.edit', $skill) }}">Edit skill</a>
        @endif
    </div>
    <div class="stack">
        <div class="card">
            <p>{{ $skill->description }}</p>
            @if ($skill->is_published)
                <div class="snippet">
                <code id="skill-prompt">Use the {{ $skill->slug }} skill from Saptastic. Ask me what you need to get started.</code>
                    <button class="btn secondary" data-copy="skill-prompt">Copy prompt</button>
                </div>
            @else
                <p class="muted">Only administrators can view this draft.</p>
            @endif
        </div>
        <article class="card prose">
            {!! Str::markdown($skill->instructions, ['html_input' => 'strip', 'allow_unsafe_links' => false, 'max_nesting_level' => 20]) !!}
        </article>
    </div>
</x-layout>
