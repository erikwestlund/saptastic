<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;

class ConnectionController extends Controller
{
    public function index(Request $request): Response
    {
        $secret = $request->session()->pull('new_connection');

        return response()->view('connections.index', [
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
        abort_unless(ctype_digit($connection), 404);
        $request->user()->tokens()->findOrFail($connection)->delete();

        return to_route('connections.index')->with('status', 'Token revoked.');
    }
}
