<x-layout title="Guidance">
    <div class="page-head">
        <div>
            <h1>Guidance</h1>
            <p class="muted">Instructions your connected agent can use when drafting or reviewing a plan.</p>
        </div>
        <a class="btn" href="{{ route('guidelines.create') }}">Add guidance</a>
    </div>

    <div class="stack">
        @foreach (['Personal guidance' => true, 'Randomized trial examples' => false] as $heading => $personal)
            @php($entries = $guidelines->filter(fn ($item) => ($item->user_id !== null) === $personal))
            @if ($entries->isNotEmpty())
                <section class="stack">
                    <div>
                        <h2>{{ $heading }}</h2>
                        @unless ($personal)
                            <p class="muted">These prompts illustrate how to apply ICH guidance. Have a trial statistician review any conclusions.</p>
                        @endunless
                    </div>
                    <div class="grid">
                        @foreach ($entries as $guideline)
                            <article class="card">
                                <div class="row">
                                    <span class="badge">{{ $guideline->category }}</span>
                                    <small class="muted">v{{ $guideline->version }}</small>
                                </div>
                                <h3><a href="{{ route('guidelines.show', $guideline) }}">{{ $guideline->title }}</a></h3>
                                <p>{{ Str::limit(str_replace('**', '', Str::before($guideline->instructions, "\n")), 155) }}</p>
                                @if ($guideline->source)
                                    <small class="muted">{{ $guideline->source }}</small>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach
        @if ($guidelines->isEmpty())
            <p class="card">Add a clinical question or review checklist to start your library.</p>
        @endif
    </div>
</x-layout>
