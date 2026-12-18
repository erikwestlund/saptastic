<x-layout title="Publications">
    <div class="stack">
        <header class="page-head">
            <div>
                <div class="eyebrow">Private library</div>
                <h1>Publications</h1>
                <p class="muted">Give your connected agents access to papers they can cite by page.</p>
            </div>
        </header>

        <section class="card">
            <form class="stack" method="POST" action="{{ route('publications.store') }}" enctype="multipart/form-data">
                @csrf
                <h2>Add a publication</h2>
                <div class="grid">
                    <label>PDF file
                        <input name="pdf" type="file" accept=".pdf,application/pdf" required>
                    </label>
                    <label>Title
                        <input name="title" value="{{ old('title') }}" placeholder="Defaults to the filename" maxlength="255">
                    </label>
                </div>
                <details @if($errors->any()) open @endif>
                    <summary style="cursor:pointer">Citation details (optional)</summary>
                    <div class="stack" style="margin-top:1rem">
                        <label>Authors
                            <input name="authors" value="{{ old('authors') }}" maxlength="3000">
                        </label>
                        <div class="grid">
                            <label>Publication year
                                <input name="year" type="number" value="{{ old('year') }}" min="1000" max="2100">
                            </label>
                            <label>DOI
                                <input name="doi" value="{{ old('doi') }}" maxlength="255">
                            </label>
                        </div>
                        <label>Abstract
                            <textarea name="abstract" rows="4" maxlength="20000">{{ old('abstract') }}</textarea>
                        </label>
                    </div>
                </details>
                <div class="row">
                    <button class="btn" type="submit">Upload PDF</button>
                    <small class="muted">Up to 25 MB. We extract text from the first {{ \App\Jobs\ExtractPublication::MAX_PAGES }} pages, including scans.</small>
                </div>
                <small class="muted">Use public literature only. Connected agents can send PDFs and excerpts to their AI providers. Keep patient information out of this prototype.</small>
            </form>
        </section>

        <section class="stack">
            <h2>Your papers</h2>
            @forelse($publications as $paper)
                <div class="card page-head" style="overflow-wrap:anywhere">
                    <div>
                        <a href="{{ route('publications.show', $paper) }}"><strong>{{ $paper->title }}</strong></a>
                        <div class="muted">{{ collect([$paper->authors, $paper->year, $paper->created_at->format('M j, Y')])->filter()->join(' · ') }}</div>
                    </div>
                    <span class="badge">{{ ucfirst($paper->attachment?->extraction_status ?? 'Unavailable') }}</span>
                </div>
            @empty
                <p class="card muted">Your library is empty. Upload a PDF to make it available in your agent’s next conversation.</p>
            @endforelse
            @if ($publications->hasPages())
                <nav class="row" aria-label="Papers">
                    @if ($publications->previousPageUrl())
                        <a class="btn secondary" href="{{ $publications->previousPageUrl() }}">Newer papers</a>
                    @endif
                    @if ($publications->nextPageUrl())
                        <a class="btn secondary" href="{{ $publications->nextPageUrl() }}">Older papers</a>
                    @endif
                </nav>
            @endif
        </section>
    </div>
</x-layout>
