<div class="row">
    <form class="row" method="POST" action="{{ route('connections.update', $connection) }}">
        @csrf
        @method('PATCH')
        @include('connections.access')
        <button class="btn secondary">Update access</button>
    </form>
    @if (str_starts_with((string)$connection, 'oauth-'))
        <form method="POST" action="{{ route('connections.destroy', $connection) }}">
            @csrf
            @method('DELETE')
            <button class="btn danger">Disconnect</button>
        </form>
    @endif
</div>
