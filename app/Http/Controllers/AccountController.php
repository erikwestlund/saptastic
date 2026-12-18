<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\SignInCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AccountController extends Controller
{
    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:254']]);
        $email = strtolower($data['email']);
        $code = (string) random_int(100000, 999999);
        $request->session()->put('challenge', [
            'email' => $email,
            'hash' => Hash::make($code),
            'expires' => now()->addMinutes(10)->timestamp,
            'attempts' => 0,
        ]);

        RateLimiter::attempt('sign-in:'.hash('sha256', $email), 3, function () use ($email, $code): void {
            User::where('email', $email)->first()?->notify(new SignInCode($code));
        }, 300);

        return redirect()->route('login', ['step' => 'code']);
    }

    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $challenge = $request->session()->get('challenge');
        if (! $challenge || $challenge['expires'] <= now()->timestamp || $challenge['attempts'] >= 5) {
            $request->session()->forget('challenge');

            return redirect()->route('login')->withErrors(['code' => 'Please request a new code.']);
        }
        $request->session()->increment('challenge.attempts');
        if (! Hash::check($data['code'], $challenge['hash'])) {
            return back()->withErrors(['code' => 'That code didn’t match. Check the latest email and try again.']);
        }
        $request->session()->forget('challenge');
        $user = User::where('email', $challenge['email'])->firstOrFail();
        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
