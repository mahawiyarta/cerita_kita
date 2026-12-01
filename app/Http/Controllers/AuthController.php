<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(Request $request): RedirectResponse
    {
        $data = $this->validate($request);

        if (! Auth::attempt($data)) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi salah.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        $request->session()->forget('is_anonymous');

        return Auth::user()->peran === 'psikolog'
            ? redirect()->route('psikolog.dashboard')
            : redirect()->route('home');
    }

    public function loginAnonymous(): RedirectResponse
    {
        $this->markAnonymous();

        return redirect()->route('home');
    }

    private function validate(Request $request): array
    {
        return $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string'],
        ]);
    }

    private function markAnonymous(): void
    {
        Auth::logout();
        session()->regenerate();
        session(['is_anonymous' => true]);
    }
}
