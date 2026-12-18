<?php

use App\Http\Controllers\ArtifactController;
use App\Http\Controllers\OAuth\ApproveMcpController;
use App\Http\Controllers\OAuth\McpAuthorizationController;
use App\Http\Controllers\OAuth\OAuthMetadataController;
use App\Http\Controllers\OAuth\RegisterMcpClientController;
use App\Http\Controllers\OAuth\RevokeTokenController;
use App\Mcp\Servers\SaptasticServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Passport\Http\Controllers\AccessTokenController;
use Laravel\Passport\Http\Controllers\DenyAuthorizationController;

Route::get('/.well-known/oauth-protected-resource/{path?}', [OAuthMetadataController::class, 'protectedResource'])
    ->where('path', '.*')
    ->name('mcp.oauth.protected-resource.nested'); // laravel/mcp's 401 challenge links here by this name

Route::get('/.well-known/oauth-authorization-server/{path?}', [OAuthMetadataController::class, 'authorizationServer'])
    ->where('path', '.*')
    ->name('mcp.oauth.authorization-server');

Route::prefix('oauth')->name('passport.')->group(function () {
    Route::post('/register', RegisterMcpClientController::class)
        ->middleware('throttle:30,1')
        ->name('register');

    Route::post('/revoke', RevokeTokenController::class)
        ->middleware('throttle:30,1')
        ->name('revoke');

    Route::post('/token', [AccessTokenController::class, 'issueToken'])
        ->middleware('throttle:30,1')
        ->name('token');

    // Signed in with a confirmed email, as for tokens and the Agents pages
    Route::get('/authorize', [McpAuthorizationController::class, 'authorize'])
        ->middleware(['web', 'auth'])
        ->name('authorizations.authorize');

    Route::post('/authorize', [ApproveMcpController::class, 'approve'])
        ->middleware(['web', 'auth'])
        ->name('authorizations.approve');

    Route::delete('/authorize', [DenyAuthorizationController::class, 'deny'])
        ->middleware(['web', 'auth'])
        ->name('authorizations.deny');
});

Mcp::web('/mcp', SaptasticServer::class)
    ->middleware(['auth:sanctum,api', 'throttle:120,1'])->name('mcp');

Route::post('/artifact-uploads/{ticket}', [ArtifactController::class, 'upload'])
    ->where('ticket', '[a-f0-9]{64}')->middleware('throttle:30,1')->name('artifacts.upload');
