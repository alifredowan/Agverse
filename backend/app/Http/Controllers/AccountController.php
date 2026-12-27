<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** What signed-in people can change about their own account. */
class AccountController extends Controller
{
    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string|current_password',
            'password' => ['required', 'string', 'min:12', 'max:72', 'different:current_password'],
        ], ['current_password.current_password' => 'Your current password is not correct.']);

        $user = $request->user();
        $user->forceFill(['password' => $data['password'], 'remember_token' => null])->save();
        $user->endSessions(except: $request->session()->getId());

        return response()->json(['message' => 'Password changed.']);
    }

    public function beginTwoFactor(Request $request)
    {
        $this->checkPassword($request);
        abort_if($request->user()->hasTwoFactor(), 409, 'Two-step sign-in is already on.');

        return response()->json(TwoFactor::begin($request->user()));
    }

    public function confirmTwoFactor(Request $request)
    {
        $code = $request->validate(['code' => 'required|string|max:20'])['code'];
        $codes = TwoFactor::confirm($request->user(), $code);
        if (! $codes) {
            throw ValidationException::withMessages(['code' => 'That code is not valid. Check the time on your phone and try the next code.']);
        }
        $request->user()->endSessions(except: $request->session()->getId());

        return response()->json(['recovery_codes' => $codes]);
    }

    public function disableTwoFactor(Request $request)
    {
        $this->checkPassword($request);
        TwoFactor::reset($request->user());

        return response()->json(['message' => 'Two-step sign-in is off.']);
    }

    private function checkPassword(Request $request): void
    {
        $request->validate(['password' => 'required|string|current_password'], ['password.current_password' => 'Your password is not correct.']);
    }
}
