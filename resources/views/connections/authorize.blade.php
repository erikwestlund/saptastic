<x-layout title="Authorize agent">
    <section class="guide card stack">
        <h1>Connect {{ $client->name }}?</h1>
        <p>Signed in as <strong>{{ $user->email }}</strong>. This app is requesting read-only access to your published skills, guidance and private publications, including original PDFs.</p>
        <p>Content the agent reads may be sent to its AI provider. You can disconnect it from the Connect page.</p>
        <p>Only connect an app you started. Check the return address before continuing.</p>
        <code>{{ $request->query('redirect_uri') ?: $client->redirect_uris[0] }}</code>
        <div class="row">
            @foreach (['approve' => 'Connect', 'deny' => 'Cancel'] as $action => $label)
                <form method="POST" action="{{ route('passport.authorizations.'.$action) }}">
                    @csrf
                    @if ($action === 'deny') @method('DELETE') @endif
                    <input type="hidden" name="auth_token" value="{{ $authToken }}">
                    <button class="btn {{ $action === 'deny' ? 'secondary' : '' }}">{{ $label }}</button>
                </form>
            @endforeach
        </div>
    </section>
</x-layout>
