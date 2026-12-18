<x-layout :title="$publication->title">
    @php
        $file = $publication->attachment;
        $status = $file->extraction_status;
    @endphp
    <div class="stack" style="overflow-wrap:anywhere">
        <a href="{{ route('publications.index') }}">← Publications</a>
        <header>
            <div class="eyebrow">Publication #{{ $publication->id }}</div>
            <h1>{{ $publication->title }}</h1>
            <p class="muted">{{ collect([$publication->authors, $publication->year, $publication->doi])->filter()->join(' · ') }}</p>
            @if ($publication->abstract)
                <p>{{ $publication->abstract }}</p>
            @endif
        </header>

        <div class="card stack">
            <div class="page-head">
                <div>
                    <strong>{{ $file->original_filename }}</strong>
                    <div class="muted">{{ \Illuminate\Support\Number::fileSize($file->size, maxPrecision: 1) }} @if($file->page_count) · {{ $file->page_count }} {{ Str::plural('page', $file->page_count) }} @endif</div>
                </div>
                <a class="btn secondary" href="{{ route('publications.download', $publication) }}">Download PDF</a>
            </div>
            <div class="row">
                <span class="badge">{{ ucfirst($status) }}</span>
                <span class="muted">
                    @if (in_array($status, ['queued', 'processing']))
                        Extracting text for your agent. {{ $publication->pages_count }} {{ Str::plural('page', $publication->pages_count) }} processed.
                        <a href="{{ route('publications.show', $publication) }}">Refresh status</a>
                    @elseif ($status === 'failed')
                        We could not extract readable text. Check that your PDF opens without a password and try uploading it again.
                    @elseif ($status === 'partial')
                        Only the first {{ $publication->pages_count }} pages are available to search.
                    @else
                        Your agent can now search this publication and cite individual pages.
                    @endif
                </span>
            </div>
        </div>

        @if (in_array($status, ['ready', 'partial']))
            <section class="card">
                <p class="eyebrow">Try this with your agent</p>
                <code>Use Saptastic to read publication #{{ $publication->id }}. Summarize the statistical methods in plain language, cite the relevant pages and flag anything the paper leaves unclear.</code>
            </section>
        @endif

        @if ($page)
            <section class="card stack">
                <div class="page-head">
                    <h2>Page {{ $page->page_number }} @if($page->ocr)<span class="badge">OCR</span>@endif</h2>
                    <nav class="row" aria-label="Extracted pages">
                        @if ($publication->pages_count > 2)
                            <form class="row" action="{{ route('publications.show', $publication) }}" method="GET">
                                <input style="width:6rem" type="number" aria-label="Page number" name="page" min="1" max="{{ $publication->pages_count }}" value="{{ $page->page_number }}" required>
                                <button class="btn secondary">Go</button>
                            </form>
                        @endif
                        @if ($page->page_number > 1)
                            <a class="btn secondary" href="{{ route('publications.show', [$publication, 'page' => $page->page_number - 1]) }}">Previous</a>
                        @endif
                        @if ($page->page_number < $publication->pages_count)
                            <a class="btn secondary" href="{{ route('publications.show', [$publication, 'page' => $page->page_number + 1]) }}">Next page</a>
                        @endif
                    </nav>
                </div>
                <small class="muted">Automatic extraction may miss figures or misread tables and symbols. Check key details against the PDF.</small>
                <div style="white-space:pre-wrap;line-height:1.65">{{ $page->content ?: 'No text detected on this page.' }}</div>
            </section>
        @endif

        @if (! $page && in_array($status, ['queued', 'processing']))
            <script>
                setTimeout(() => {
                    if (!document.hidden && !document.querySelector('details[open]') && document.activeElement === document.body) {
                        location.reload();
                    }
                }, 5000);
            </script>
        @endif
        <details>
            <summary style="cursor:pointer">Delete publication</summary>
            <form action="{{ route('publications.destroy', $publication) }}" method="POST">
                @csrf
                @method('DELETE')
                <p>This permanently deletes the stored PDF and all extracted pages.</p>
                <button class="btn danger" type="submit">Delete permanently</button>
            </form>
        </details>
    </div>
</x-layout>
