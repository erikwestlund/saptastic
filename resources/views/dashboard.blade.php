<x-layout title="Overview">
    <section class="guide">
        <h1>Draft a statistical analysis plan</h1>
        <ol class="steps">
            <li>
                <h2><a href="{{ route('connections.index') }}">Connect your agent</a></h2>
                <p>Follow the setup steps for Claude or Codex/ChatGPT. To let your agent save drafts, choose “Read and save” for artifacts.</p>
            </li>
            <li>
                <h2><a href="{{ route('publications.index') }}">Add a publication</a> <span class="muted">(optional)</span></h2>
                <p>Upload a published trial or methods paper as a PDF. Wait for text extraction to finish before asking for page citations.</p>
            </li>
            <li>
                <h2>Check the instructions</h2>
                <p>Open <a href="{{ route('skills.index') }}">Skills</a> to see how the agent will interview you. Review the <a href="{{ route('guidelines.index') }}">statistical guidance</a> and add any study-specific requirements.</p>
            </li>
            <li>
                <h2>Start a new chat with your agent</h2>
                <p>Paste this prompt, then describe your trial without patient identifiers.</p>
                <div class="snippet">
                    <p id="draft-prompt">Use Saptastic’s randomized-trial-sap skill. Ask me one question at a time about my randomized trial. Check the guidance and ask which publications to use. Draft a statistical analysis plan with page citations and list unresolved decisions for my statistician.</p>
                    <button type="button" class="btn secondary" data-copy="draft-prompt">Copy prompt</button>
                </div>
            </li>
            <li>
                <h2><a href="{{ route('artifacts.index') }}">Save the draft in your library</a></h2>
                <p><a href="{{ route('artifacts.create') }}">Paste text or upload a file</a>, or send this prompt to an agent with permission to save.</p>
                <div class="snippet">
                    <p id="save-prompt">Save the draft as an analysis plan in my Saptastic library. If it’s a revision, confirm which existing plan to update first. Give me the saved version number and link.</p>
                    <button type="button" class="btn secondary" data-copy="save-prompt">Copy prompt</button>
                </div>
            </li>
        </ol>
    </section>
</x-layout>
