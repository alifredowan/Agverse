<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Admin sign-in: password first, then an authenticator code for accounts that use one. */
class AuthController extends Controller
{
    private const CHALLENGE_MINUTES = 10;

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email|max:255', 'password' => 'required|string|max:255']);
        $request->session()->forget('two_factor');

        if (! Auth::validate($credentials)) {
            throw ValidationException::withMessages(['email' => 'Invalid email or password.']);
        }
        $user = Auth::getLastAttempted();

        if ($user->hasTwoFactor()) {
            // Not signed in yet: only the fact that the password was right is remembered.
            $request->session()->regenerate();
            $request->session()->put('two_factor', ['id' => $user->id, 'at' => now()->timestamp]);

            return redirect('/admin/two-factor');
        }

        return $this->signIn($request, $user);
    }

    public function challenge(Request $request)
    {
        return $this->pending($request) ? view('cms.login', ['challenge' => true]) : redirect('/admin/login');
    }

    public function verify(Request $request)
    {
        $user = $this->pending($request);
        if (! $user) {
            return redirect('/admin/login')->withErrors(['email' => 'That took too long. Please sign in again.']);
        }
        $code = $request->validate(['code' => 'required|string|max:20'])['code'];

        // Counted per account, so changing IP address does not buy more guesses.
        $key = 'two-factor:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }
        RateLimiter::hit($key, 300);
        if (! TwoFactor::verify($user, $code)) {
            throw ValidationException::withMessages(['code' => 'That code is not valid. Wait for the next one and try again.']);
        }
        RateLimiter::clear($key);
        $request->session()->forget('two_factor');

        return $this->signIn($request, $user);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/admin/login');
    }

    private function signIn(Request $request, User $user)
    {
        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/admin/media');
    }

    private function pending(Request $request): ?User
    {
        $pending = $request->session()->get('two_factor');
        if (! $pending || $pending['at'] < now()->subMinutes(self::CHALLENGE_MINUTES)->timestamp) {
            $request->session()->forget('two_factor');

            return null;
        }

        return User::find($pending['id']);
    }
}
