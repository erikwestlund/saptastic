<x-layout title="Authorize agent">
    <section class="guide card stack">
        @php
            $returnUrl = $request->query('redirect_uri') ?: $client->redirect_uris[0];
            $host = strtolower(parse_url($returnUrl, PHP_URL_HOST));
        @endphp
        <h1>Connect {{ $client->name }}</h1>
        <p>{{ $client->name }} is asking to use Saptastic as <strong>{{ $user->name }}</strong> ({{ $user->email }}).
            @if (in_array($host, ['localhost', '127.0.0.1', '[::1]'], true))
                After you approve, you’ll return to the app on this computer.
            @else
                After you approve, you’ll return to <strong>{{ $host }}</strong>.
            @endif
        </p>
        <div>
            <h2>Read-only access to reference materials</h2>
            <p>The app can read published skills, your guidance and your private publications, including original PDFs. It can’t change these materials.</p>
        </div>
        <div>
            @include('connections.access', ['access' => 'none', 'formId'=>'approve-agent'])
            <small>Artifact access applies to all drafts, uploaded files and previous versions for this account. Read and save lets this agent create artifacts and add versions. It can’t delete them.</small>
        </div>
        <p class="muted">The app may share what it reads with its AI provider. You can disconnect it on the <a href="{{ route('connections.index') }}">Connect page</a>.</p>
        <div class="row">
            @foreach (['approve' => 'Connect', 'deny' => 'Cancel'] as $action => $label)
                <form id="{{ $action }}-agent" method="POST" action="{{ route('passport.authorizations.'.$action) }}">
                    @csrf
                    @if ($action === 'deny') @method('DELETE') @endif
                    <input type="hidden" name="auth_token" value="{{ $authToken }}">
                    <button class="btn {{ $action === 'deny' ? 'secondary' : '' }}">{{ $label }}</button>
                </form>
            @endforeach
        </div>
    </section>
</x-layout>
