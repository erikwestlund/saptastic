<?php

namespace App\Providers;

use App\Http\Controllers\OAuth\McpAuthorizationController;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Passport::ignoreRoutes();
        $this->app->when(McpAuthorizationController::class)->needs(StatefulGuard::class)->give(fn () => Auth::guard('web'));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Passport::tokensCan(['mcp:use' => 'Read Saptastic through MCP']);
        Passport::setDefaultScope('mcp:use');
        Passport::tokensExpireIn(now()->addHour());
        Passport::refreshTokensExpireIn(now()->addDays(30));
        Passport::authorizationView('connections.authorize');
    }
}
