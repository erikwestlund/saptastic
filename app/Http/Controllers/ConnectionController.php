<?php

namespace App\Http\Controllers;

use App\Http\Controllers\OAuth\RevokeTokenController;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Passport\Token;

class ConnectionController extends Controller
{
    public function index(Request $request): Response
    {
        $secret = $request->session()->pull('new_connection');

        return response()->view('connections.index', [
            'agents' => $this->activeAgents($request)->with('client')->latest()->get()->unique('client_id'),
            'permissions' => DB::table('library_permissions')->where('user_id', $request->user()->id)->pluck('access', 'client_id'),
            'tokens' => $request->user()->tokens()->latest('id')->get(),
            'newToken' => $secret ? Crypt::decryptString($secret) : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'access' => 'sometimes|in:none,read,write']);
        $token = $request->user()->createToken($data['name'], $this->abilities($data['access'] ?? 'none'));

        return to_route('connections.index')->with('new_connection', Crypt::encryptString($token->plainTextToken));
    }

    private function activeAgents(Request $request): Builder
    {
        return Token::where('user_id', $request->user()->id)->where('revoked', false)
            ->where(function (Builder $query): void {
                $query->where('expires_at', '>', now())->orWhereHas('refreshToken', fn (Builder $refresh) => $refresh->where('revoked', false)->where('expires_at', '>', now()));
            });
    }

    private function abilities(string $access): array
    {
        return match ($access) {
            'write' => ['mcp:read', 'library:read', 'library:write'],
            'read' => ['mcp:read', 'library:read'],
            default => ['mcp:read'],
        };
    }

    public function update(Request $request, string $connection): RedirectResponse
    {
        $access = $request->validate(['access' => 'required|in:none,read,write'])['access'];
        if (str_starts_with($connection, 'oauth-')) {
            $client = substr($connection, 6);
            abort_unless(Str::isUuid($client) && $this->activeAgents($request)->where('client_id', $client)->exists(), 404);
            $request->user()->setLibraryAccess($client, $access);
        } else {
            abort_unless(ctype_digit($connection), 404);
            $request->user()->tokens()->findOrFail($connection)->update(['abilities' => $this->abilities($access)]);
        }

        return to_route('connections.index')->with('status', 'Artifact access updated. Refresh your agent’s tools or start a new chat.');
    }

    public function destroy(Request $request, string $connection): RedirectResponse
    {
        if (str_starts_with($connection, 'oauth-')) {
            $client = substr($connection, 6);
            abort_unless(Str::isUuid($client), 404);
            RevokeTokenController::disconnect($request->user()->id, $client);

            return to_route('connections.index')->with('status', 'Agent disconnected.');
        }
        abort_unless(ctype_digit($connection), 404);
        $request->user()->tokens()->findOrFail($connection)->delete();

        return to_route('connections.index')->with('status', 'Token revoked.');
    }
}
