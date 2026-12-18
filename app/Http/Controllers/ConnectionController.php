<?php

namespace App\Http\Controllers;

use App\Http\Controllers\OAuth\RevokeTokenController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Laravel\Passport\Token;

class ConnectionController extends Controller
{
    public function index(Request $request): Response
    {
        $secret = $request->session()->pull('new_connection');

        return response()->view('connections.index', [
            'agents' => Token::with('client')->where('user_id', $request->user()->id)->where('revoked', false)
                ->where(function ($query) {
                    $query->where('expires_at', '>', now())->orWhereHas('refreshToken', fn ($refresh) => $refresh->where('revoked', false)->where('expires_at', '>', now()));
                })->latest()->get()->unique('client_id'),
            'tokens' => $request->user()->tokens()->latest('id')->get(),
            'newToken' => $secret ? Crypt::decryptString($secret) : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80']]);
        $token = $request->user()->createToken($data['name'], ['mcp:read']);

        return to_route('connections.index')->with('new_connection', Crypt::encryptString($token->plainTextToken));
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
