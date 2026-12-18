<x-layout title="Connect">
    <div class="guide stack">
        <h1>Connect your agent</h1>
        @if ($agents->isNotEmpty())
            <section class="card stack">
                <h2>Connected agents</h2>
                <p>Choose which agents can read your private artifacts or save new versions. No agent can delete artifacts.</p>
                @foreach ($agents as $agent)
                    <div>
                        <strong>{{ $agent->client->name }}</strong>
                        @include('connections.permissions', ['connection'=>'oauth-'.$agent->client_id, 'access'=>$permissions[$agent->client_id] ?? 'none'])
                    </div>
                @endforeach
            </section>
        @endif
        <div>
            <div class="switcher">
                @foreach (['claude' => 'Claude', 'chatgpt' => 'Codex/ChatGPT'] as $id => $label)
                    <a href="{{ route('connections.index', ['app' => $id]) }}" @if(request('app','claude') === $id) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </div>
            <h2>Desktop app</h2>
            <ol class="steps">
                @if (request('app') === 'chatgpt')
                    <li>In ChatGPT, open <strong>Settings → Plugins</strong> and select <strong>Add → Add MCP server</strong>.</li>
                    <li>Name the server <strong>saptastic</strong>, choose <strong>Streamable HTTP</strong>, and paste this URL.
                @else
                    <li>In Claude, open <strong>Customize → Connectors</strong> and select <strong>Add → Custom connector</strong>.</li>
                    <li>Paste this server address. Choose <strong>Sign in now</strong> and <strong>Register automatically</strong>. Leave request headers blank.
                @endif
                    <div class="snippet"><code id="endpoint">{{ url('/mcp') }}</code><button class="btn secondary" data-copy="endpoint">Copy URL</button></div>
                </li>
                @if (request('app') === 'chatgpt')
                    <li>Leave the bearer token and header fields blank and select <strong>Save</strong>.</li>
                    <li>In the server list, select <strong>Authenticate</strong> next to <strong>saptastic</strong>.</li>
                @endif
                <li>Sign in to Saptastic, choose artifact access and select <strong>Connect</strong>.</li>
            </ol>
        </div>
        <div>
            <h2>Command line</h2>
            @if (request('app') === 'chatgpt')
                <div class="snippet"><code id="codex">codex mcp add saptastic --url {{ url('/mcp') }}</code><button class="btn secondary" data-copy="codex">Copy command</button></div>
                <div class="snippet"><code id="login">codex mcp login saptastic</code><button class="btn secondary" data-copy="login">Copy command</button></div>
            @else
                <div class="snippet"><code id="claude">claude mcp add --transport http saptastic {{ url('/mcp') }}</code><button class="btn secondary" data-copy="claude">Copy command</button></div>
                <p>Start <code>claude</code>, run <code>/mcp</code>, choose <strong>saptastic</strong> and authenticate.</p>
            @endif
            <p>Approve the connection in your browser. Then <a href="{{ route('dashboard') }}">copy the starter prompt</a> into a new chat.</p>
        </div>
        <p class="muted">The agent can read published skills, guidance and your private papers. Content it reads may go to its AI provider.</p>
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

        <details class="card" @if ($tokens->isNotEmpty() || $errors->any()) open @endif>
            <summary>Manual access tokens</summary>
            <p>For clients without OAuth, send the token in the Authorization header as <code>Bearer &lt;token&gt;</code>.</p>
            <form method="POST" action="{{ route('connections.store') }}">
                @csrf
                @include('connections.access', ['access'=>'none'])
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
                    @include('connections.permissions', ['connection'=>$token->id, 'access'=>\App\Models\User::tokenAccess($token)])
                    <form action="{{ route('connections.destroy', $token->id) }}" method="POST"
                          onsubmit="return confirm('Revoke this token? The client will lose access immediately.')">
                        @csrf
                        @method('DELETE')
                        <button class="btn danger" aria-label="Revoke {{ $token->name }}">Revoke</button>
                    </form>
                </div>
            @endforeach
        </details>
    </div>
</x-layout>
