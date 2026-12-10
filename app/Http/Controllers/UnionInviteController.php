<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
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
        $user = $this->validInvites($token)->first();

        abort_if(! $user, 404, 'This invitation link is invalid or has expired.');

        return view('auth.accept-invite', [
            'user' => $user,
            'token' => $token,
        ]);
    }

    public function complete(Request $request, string $token): RedirectResponse
    {
        $user = $this->validInvites($token)->first();

        abort_if(! $user, 404, 'This invitation link is invalid or has expired.');

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);

        $updated = $this->validInvites($token)->whereKey($user->id)->update([
            'password' => Hash::make($validated['password']),
            'email_verified_at' => $user->email_verified_at ?? now(),
            'activated_at' => now(),
            'invite_token_hash' => null,
            'invite_expires_at' => null,
        ]);
        abort_unless($updated === 1, 404, 'This invitation link is invalid or has expired.');

        Auth::login($user->refresh());
        $request->session()->regenerate();

        return redirect()->route('union.cases.index')
            ->with('success', 'Account activated. Welcome to the BiT reporting workspace.');
    }

    private function validInvites(string $token): Builder
    {
        abort_if(strlen($token) < 20, 404, 'This invitation link is invalid or has expired.');

        return User::where('invite_token_hash', hash('sha256', $token))
            ->where('invite_expires_at', '>', now())
            ->where('is_active', true)
            ->whereNull('activated_at');
    }
}
