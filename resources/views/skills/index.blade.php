<x-layout title="Skills">
    <div class="page-head">
        <div>
            <h1>Skills</h1>
            <p class="muted">Reusable workflows for your connected agent.</p>
        </div>
        @if (auth()->user()->is_admin)
            <a class="btn" href="{{ route('skills.create') }}">Add skill</a>
        @endif
    </div>
    <div class="grid">
        @forelse ($skills as $skill)
            <article class="card">
                <div class="row">
                    <span class="badge">{{ $skill->is_published ? 'Published' : 'Draft' }}</span>
                    <small class="muted">v{{ $skill->version }}</small>
                </div>
                <h2><a href="{{ route('skills.show', $skill) }}">{{ $skill->name }}</a></h2>
                <p>{{ $skill->description }}</p>
                <code>{{ $skill->slug }}</code>
            </article>
        @empty
            <p class="card">No skills are available yet.</p>
        @endforelse
    </div>
</x-layout>
