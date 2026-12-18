<x-layout title="Library">
    <header class="page-head library-header">
        <h1>Library</h1>
        <a class="btn" href="{{ route('artifacts.create') }}">New artifact</a>
    </header>
    @include('artifacts.tabs')

    <div class="stack">
        <form class="library-filters" method="get" action="{{ route('artifacts.index') }}" role="search">
            <label>Search
                <input type="search" name="q" maxlength="200" value="{{ request()->string('q') }}" placeholder="Search by title">
            </label>
            <label>Type
                <select name="kind">
                    <option value="">All types</option>
                    @foreach (\App\Models\Artifact::KINDS as $key => $name)
                        <option value="{{ $key }}" @selected(request('kind') === $key)>{{ $name }}</option>
                    @endforeach
                </select>
            </label>
            <div class="row">
                <button class="btn secondary" type="submit">Search</button>
                @if (request()->filled('q') || request()->filled('kind'))
                    <a href="{{ route('artifacts.index') }}">Clear</a>
                @endif
            </div>
        </form>

        @if ($artifacts->isNotEmpty())
            <ul class="library-list" aria-label="Artifacts">
                @foreach ($artifacts as $item)
                    <li>
                        <div class="library-title">
                            <h2><a href="{{ route('artifacts.show', $item) }}">{{ $item->title }}</a></h2>
                            <small>{{ \App\Models\Artifact::KINDS[$item->kind] }} · {{ $item->latestVersion->filename }}</small>
                        </div>
                        <div>
                            <span class="badge">v{{ $item->version }}</span>
                            <small>Updated {{ $item->updated_at->format('M j, Y') }}</small>
                        </div>
                        <a class="btn secondary" aria-label="Download {{ $item->title }}, version {{ $item->version }}"
                           href="{{ route('artifacts.download', ['artifact' => $item, 'version' => $item->version]) }}">Download</a>
                    </li>
                @endforeach
            </ul>
        @elseif (request()->filled('q') || request()->filled('kind'))
            <p class="card">No artifacts match those filters. <a href="{{ route('artifacts.index') }}">Show all artifacts</a></p>
        @else
            <section class="card">
                <h2>No artifacts yet</h2>
                <p>Write a draft or upload a file. Each time you save a new version, the earlier ones stay available here.</p>
                <a href="{{ route('artifacts.create') }}">Create your first artifact</a>
            </section>
        @endif
        @if ($artifacts->hasPages())
            <nav aria-label="Artifact pages">
                @if ($artifacts->previousPageUrl())
                    <a class="btn secondary" href="{{ $artifacts->previousPageUrl() }}">Previous page</a>
                @endif
                @if ($artifacts->nextPageUrl())
                    <a class="btn secondary" href="{{ $artifacts->nextPageUrl() }}">Next page</a>
                @endif
            </nav>
        @endif
    </div>
</x-layout>
