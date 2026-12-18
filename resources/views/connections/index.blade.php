<x-layout title="Connect">
    <div class="page-head">
        <div>
            <h1>Connect your agent</h1>
            <p class="muted">Give an MCP client read access to skills, guidelines and your private publications.</p>
        </div>
    </div>

    <div class="stack">
        @if ($newToken)
            <section class="card stack" role="status">
                <h2>Copy your token now</h2>
                <p>This is the only time you can see it. Keep it out of chats and shared files.</p>
                <div class="row">
                    <input id="new-token" readonly value="{{ $newToken }}" aria-label="New access token"
                           autocomplete="off" spellcheck="false" style="flex: 1; min-width: 12rem">
                    <button type="button" class="btn" data-copy="new-token">Copy token</button>
                </div>
            </section>
        @endif

        <section class="card stack">
            <h2>Access tokens</h2>
            <form method="POST" action="{{ route('connections.store') }}">
                @csrf
                <label for="name">Token name</label>
                <div class="row">
                    <input name="name" id="name" placeholder="e.g. Codex on my laptop" maxlength="80"
                           required value="{{ old('name') }}" style="flex: 1; min-width: 12rem">
                    <button class="btn">Create token</button>
                </div>
            </form>
            <p class="muted">Create a separate token for each client so you can revoke access individually.</p>
            @foreach ($tokens as $token)
                <div class="row">
                    <div style="flex: 1; min-width: 10rem; overflow-wrap: anywhere">
                        <strong>{{ $token->name }}</strong>
                        <div class="muted">
                            Created {{ $token->created_at->toFormattedDateString() }} ·
                            {{ $token->last_used_at ? 'Last used '.$token->last_used_at->diffForHumans() : 'Never used' }}
                        </div>
                    </div>
                    <form action="{{ route('connections.destroy', $token->id) }}" method="POST"
                          onsubmit="return confirm('Revoke this token? The client will lose access immediately.')">
                        @csrf
                        @method('DELETE')
                        <button class="btn danger" aria-label="Revoke {{ $token->name }}">Revoke</button>
                    </form>
                </div>
            @endforeach
        </section>

        <section class="card stack">
            <h2>Client setup</h2>
            <div class="row">
                <span class="badge">MCP endpoint</span>
                <code id="endpoint">{{ url('/mcp') }}</code>
                <button type="button" class="btn secondary" data-copy="endpoint">Copy URL</button>
            </div>
            <p>Set <code>SAPTASTIC_TOKEN</code> in your client’s environment. For Bash or Zsh, run the line below, paste the token at the hidden prompt and press Enter.</p>
            <pre>read -rs SAPTASTIC_TOKEN &amp;&amp; export SAPTASTIC_TOKEN</pre>
            <p class="muted">This lasts for the current terminal session. Launch the client from that terminal.</p>
            <div>
                <div class="row">
                    <h3>Codex</h3>
                    <button type="button" class="btn secondary" data-copy="codex">Copy command</button>
                </div>
                <pre id="codex">codex mcp add saptastic --url {{ url('/mcp') }} --bearer-token-env-var SAPTASTIC_TOKEN</pre>
            </div>
            <div>
                <div class="row">
                    <h3>Claude Code</h3>
                    <button type="button" class="btn secondary" data-copy="claude">Copy command</button>
                </div>
                <pre id="claude">claude mcp add --transport http saptastic {{ url('/mcp') }} --header 'Authorization: Bearer ${SAPTASTIC_TOKEN}'</pre>
            </div>
            <p>Start a new chat and try “List the Saptastic skills and guidelines available to me.”</p>
            <p class="muted">Your agent may send retrieved documents to its model provider. Only upload materials you can share with that service.</p>
        </section>
    </div>

    <script>
        for (const button of document.querySelectorAll('[data-copy]')) {
            button.addEventListener('click', async () => {
                const source = document.getElementById(button.dataset.copy);
                const label = button.textContent;
                try {
                    await navigator.clipboard.writeText(source.value || source.textContent);
                    button.textContent = 'Copied';
                } catch {
                    if (source.select) source.select();
                    else window.getSelection().selectAllChildren(source);
                    button.textContent = 'Copy selected text manually';
                }
                setTimeout(() => button.textContent = label, 2200);
            });
        }
    </script>
</x-layout>
