<?php

namespace App\Services;

use App\Models\Artifact;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Laravel\Passport\AccessToken;
use Laravel\Passport\Token;

class ArtifactUpload
{
    public function __construct(private ArtifactStore $store) {}

    public function issue(User $user, string $title, string $kind): string
    {
        abort_unless($user->canSaveArtifacts(), 403);
        $token = $user->currentAccessToken();
        $ticket = bin2hex(random_bytes(32));
        $key = 'artifact-upload:'.hash('sha256', $ticket);
        Cache::put($key, [
            'user' => $user->id, 'title' => $title, 'kind' => $kind,
            'oauth' => $token instanceof AccessToken,
            'token' => $token instanceof AccessToken ? $token->oauth_access_token_id : $token->id,
        ], now()->addMinutes(10));

        return route('artifacts.upload', ['ticket' => $ticket]);
    }

    public function redeem(string $ticket, UploadedFile $file): Artifact
    {
        $key = 'artifact-upload:'.hash('sha256', $ticket);
        $grant = Cache::lock($key.':lock', 10)->get(fn () => Cache::pull($key));
        abort_unless($grant, 410, 'Upload link expired or already used.');
        $user = User::findOrFail($grant['user']);
        if ($grant['oauth']) {
            $token = Token::where('user_id', $user->id)->where('revoked', false)
                ->where('expires_at', '>', now())->findOrFail($grant['token']);
            $user->withAccessToken(new AccessToken(['oauth_client_id' => $token->client_id]));
        } else {
            $token = $user->tokens()->findOrFail($grant['token']);
            abort_if($token->expires_at?->isPast(), 403);
            $user->withAccessToken($token);
        }
        abort_unless($user->canSaveArtifacts(), 403);

        return $this->store->save($user, $grant['title'], $grant['kind'], $file, source: 'mcp');
    }
}
