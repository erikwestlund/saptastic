@php
    $fileMode = old('mode', isset($version) && $version->content === null ? 'upload' : 'text') === 'upload';
    $extensions = \App\Services\ArtifactStore::EXTENSIONS;
@endphp
<fieldset class="library-editor stack" id="artifact-editor">
    <legend>{{ isset($version) ? 'New version' : 'Content' }}</legend>
    <div class="row">
        <label><input type="radio" name="mode" value="text" @checked(!$fileMode)> Markdown</label>
        <label><input type="radio" name="mode" value="upload" @checked($fileMode)> Upload a file</label>
    </div>
    <div class="stack" data-mode="text" @if ($fileMode) hidden @endif>
        <div class="page-head">
            <label for="artifact-content">Markdown text</label>
            <button type="button" class="btn secondary" data-copy="artifact-content">Copy text</button>
        </div>
        <textarea id="artifact-content" name="content" rows="17" required maxlength="200000" @disabled($fileMode) placeholder="Write your draft or paste it here.">{{ old('content', $version->content ?? '') }}</textarea>
    </div>
    <div class="stack" data-mode="upload" @if (!$fileMode) hidden @endif>
        <label>File
            <input type="file" name="file" accept=".{{ implode(',.', $extensions) }}" required @disabled(!$fileMode)>
        </label>
        <small>Up to 25 MB. {{ strtoupper(implode(', ', $extensions)) }}.</small>
        <p class="muted">PDFs are saved as original files. Upload a paper to <a href="{{ route('publications.index') }}">Publications</a> for page extraction and citations.</p>
    </div>
    <small>Use public or synthetic material only. Connected agents may send content to their AI providers.</small>
</fieldset>
<script>
    document.getElementById('artifact-editor').addEventListener('change', event => {
        if (event.target.name !== 'mode') return;
        for (const panel of event.currentTarget.querySelectorAll('[data-mode]')) {
            panel.hidden = panel.dataset.mode !== event.target.value;
            panel.querySelector('input, textarea').disabled = panel.hidden;
        }
    });
</script>
