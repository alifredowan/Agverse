<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Team accounts. Every route here is for admins only. */
class UserController extends Controller
{
    public function index()
    {
        return response()->json(User::orderBy('email')->get()->map(fn (User $u) => self::row($u)));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'role' => ['required', Rule::in(User::ROLES)],
        ]);
        $password = Str::password(20, symbols: false);
        $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $password]);
        $user->role = $data['role'];
        $user->save();

        return response()->json(['user' => self::row($user), 'password' => $password], 201);
    }

    public function role(Request $request, User $user)
    {
        $role = $request->validate(['role' => ['required', Rule::in(User::ROLES)]])['role'];
        $this->notSelf($request, $user);

        return DB::transaction(function () use ($user, $role) {
            if ($role !== 'admin') {
                $this->keepAnAdmin($user);
            }
            $user->forceFill(['role' => $role])->save();

            return response()->json(self::row($user));
        });
    }

    public function resetTwoFactor(Request $request, User $user)
    {
        $this->notSelf($request, $user);
        TwoFactor::reset($user);
        $user->endSessions();

        return response()->json(self::row($user));
    }

    public function destroy(Request $request, User $user)
    {
        $this->notSelf($request, $user);
        DB::transaction(function () use ($user) {
            $this->keepAnAdmin($user);
            $user->endSessions();
            $user->delete();
        });

        return response()->json(['deleted' => $user->id]);
    }

    private function notSelf(Request $request, User $user): void
    {
        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['user' => 'You cannot do this to your own account. Ask another admin.']);
        }
    }

    /** Two admins removing each other at the same moment must not leave the site without one. */
    private function keepAnAdmin(User $leaving): void
    {
        $admins = User::where('role', 'admin')->orderBy('id')->lockForUpdate()->pluck('id');
        if ($admins->reject(fn ($id) => $id === $leaving->id)->isEmpty()) {
            throw ValidationException::withMessages(['user' => 'The site needs at least one admin.']);
        }
    }

    private static function row(User $user): array
    {
        return ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role,
            'two_factor' => $user->hasTwoFactor(), 'created_at' => $user->created_at];
    }
}
