<x-layout :title="$guideline->title">
    <div class="page-head">
        <div>
            <a href="{{ route('guidelines.index') }}">← Guidance</a>
            <h1>{{ $guideline->title }}</h1>
            <div class="row">
                <span class="badge">{{ $guideline->category }}</span>
                <span class="muted">{{ $guideline->user_id ? 'Personal' : 'Example' }} · Version {{ $guideline->version }}</span>
            </div>
        </div>
        @if ($guideline->ownedBy(auth()->user()))
            <a class="btn" href="{{ route('guidelines.edit', $guideline) }}">Edit guidance</a>
        @endif
    </div>
    <div class="stack">
        <article class="card prose">
            {!! Str::markdown($guideline->instructions, ['html_input' => 'strip', 'allow_unsafe_links' => false, 'max_nesting_level' => 20]) !!}
        </article>
        @if ($guideline->source || $guideline->source_url)
            <div class="card">
                <p class="eyebrow">Reference</p>
                @if ($guideline->source_url)
                    <a href="{{ $guideline->source_url }}" rel="noreferrer" target="_blank">{{ $guideline->source ?: $guideline->source_url }} ↗</a>
                @else
                    {{ $guideline->source }}
                @endif
            </div>
        @endif
        @if ($guideline->user_id === null)
            <p class="muted">This example is a starting point for discussion with a trial statistician.</p>
        @endif
    </div>
</x-layout>
