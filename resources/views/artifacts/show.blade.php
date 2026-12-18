<x-layout :title="$artifact->title">
    @php($latest = $version->version === $artifact->version)
    <div class="stack">
        <a href="{{ route('artifacts.index') }}">← Library</a>
        <div class="page-head library-header">
            <div class="library-title">
                <h1>{{ $artifact->title }}</h1>
                <p class="muted">{{ \App\Models\Artifact::KINDS[$artifact->kind] }} · Artifact #{{ $artifact->id }} · Version {{ $version->version }} of {{ $artifact->version }}</p>
            </div>
            <a class="btn secondary" href="{{ route('artifacts.download', ['artifact' => $artifact, 'version' => $version->version]) }}">Download v{{ $version->version }}</a>
        </div>
        <div class="library-workspace">
            <section class="stack">
                <div class="library-file">
                    <strong>{{ $version->filename }}</strong>
                    <small>{{ \Illuminate\Support\Number::fileSize($version->size, maxPrecision: 1) }} · Saved {{ $version->created_at->format('M j, Y, H:i T') }} via {{ $version->source === 'mcp' ? 'MCP' : 'web' }}</small>
                </div>
                @if ($latest)
                    <form class="stack" action="{{ route('artifacts.revise', $artifact) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="expected_version" value="{{ old('expected_version', $artifact->version) }}">
                        @if ((int) old('expected_version', $artifact->version) !== $artifact->version)
                            <p class="notice">A newer version is available. Copy your changes before <a href="{{ route('artifacts.show', $artifact) }}">opening the latest version</a>.</p>
                        @endif
                        @include('artifacts.editor')
                        <div class="row">
                            <button type="submit" class="btn">Save new version</button>
                            <small>Earlier versions will stay available.</small>
                        </div>
                    </form>
                @else
                    @if (old('expected_version') !== null && old('content') !== null)
                        <p class="notice">Copy your changes before leaving this page.</p>
                        <div class="page-head library-header">
                            <label for="unsaved-changes">Unsaved changes</label>
                            <button type="button" class="btn secondary" data-copy="unsaved-changes">Copy text</button>
                        </div>
                        <textarea id="unsaved-changes" rows="12" readonly>{{ old('content') }}</textarea>
                    @endif
                    <p class="notice">This version is read-only. <a href="{{ route('artifacts.show', $artifact) }}">Open the latest version</a> to make changes.</p>
                    @if ($version->content !== null)
                        <div class="page-head library-header">
                            <label for="artifact-content">Markdown text</label>
                            <button type="button" class="btn secondary" data-copy="artifact-content">Copy text</button>
                        </div>
                        <textarea id="artifact-content" rows="17" readonly>{{ $version->content }}</textarea>
                    @endif
                @endif
            </section>
            <aside class="stack">
                <section class="card">
                    <h2>Version history</h2>
                    <ol class="library-history">
                        @foreach ($versions as $entry)
                            <li>
                                <div>
                                    <a href="{{ route('artifacts.show', $entry->version === $artifact->version ? $artifact : [$artifact, 'version' => $entry->version]) }}" @if ($version->version === $entry->version) aria-current="page" @endif>Version {{ $entry->version }}</a>
                                    @if ($entry->version === $artifact->version)<span class="badge">Latest</span>@endif
                                    <small>{{ $entry->created_at->format('M j, Y') }} · {{ $entry->source === 'mcp' ? 'MCP' : 'Web' }}</small>
                                </div>
                                <a href="{{ route('artifacts.download', ['artifact' => $artifact, 'version' => $entry->version]) }}" aria-label="Download version {{ $entry->version }}">Download</a>
                            </li>
                        @endforeach
                    </ol>
                </section>
                <details class="library-delete">
                    <summary>Delete artifact</summary>
                    <form class="stack" method="POST" action="{{ route('artifacts.destroy', $artifact) }}">
                        @csrf
                        @method('DELETE')
                        <p>This permanently deletes “{{ $artifact->title }}” and all its versions.</p>
                        <label><input type="checkbox" required> Delete all versions</label>
                        <button class="btn danger" type="submit">Delete permanently</button>
                    </form>
                </details>
            </aside>
        </div>
    </div>
</x-layout>
