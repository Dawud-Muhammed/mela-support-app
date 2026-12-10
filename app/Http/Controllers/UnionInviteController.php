<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UnionInviteController extends Controller
{
    public function show(string $token): View
    {
        $user = $this->findValidInvite($token);

        abort_if(! $user, 404, 'This invitation link is invalid or has expired.');

        return view('auth.accept-invite', [
            'user' => $user,
            'token' => $token,
        ]);
    }

    public function complete(Request $request, string $token): RedirectResponse
    {
        $user = $this->findValidInvite($token);

        abort_if(! $user, 404, 'This invitation link is invalid or has expired.');

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'email_verified_at' => $user->email_verified_at ?? now(),
            'activated_at' => now(),
            'invite_token_hash' => null,
            'invite_expires_at' => null,
            'is_active' => true,
        ])->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('union.cases.index')
            ->with('success', 'Account activated. Welcome to the BiT reporting workspace.');
    }

    private function findValidInvite(string $token): ?User
    {
        if (strlen($token) < 20) {
            return null;
        }

        return User::where('invite_token_hash', hash('sha256', $token))
            ->where('invite_expires_at', '>', now())
            ->first();
    }
}
