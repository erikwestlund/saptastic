<x-layout title="Overview">
    <div class="page-head">
        <div>
            <div class="eyebrow">Research workspace</div>
            <h1>Welcome, {{ Str::before(auth()->user()->name, ' ') }}.</h1>
        </div>
        <a class="btn" href="{{ route('connections.index') }}">Connect an agent →</a>
    </div>
    <div class="stack">
        <section class="card prompt">
            <div class="eyebrow">Try this in your connected agent</div>
            <h2>“Use Saptastic’s randomized trial SAP skill. Interview me about my clinical question, one decision at a time. Flag anything I should discuss with a statistician.”</h2>
        </section>
        <div class="grid thirds">
            @foreach ([
                ['skills','Skills','Choose an interview or review workflow for your agent.'],
                ['guidelines','Guidance','Explore example checks and add your own statistical instructions.'],
                ['publications','Publications','Upload a paper so your agent can cite specific pages.']
            ] as [$key,$label,$hint])
            <a class="card tile" href="{{ route($key.'.index') }}"><h2>{{ $label }} ↗</h2><p class="muted">{{ $hint }}</p></a>
            @endforeach
        </div>
    </div>
</x-layout>
