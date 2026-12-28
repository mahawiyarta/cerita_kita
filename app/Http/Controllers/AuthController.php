<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    // UC-1.1 Login. Angka pada komentar mengikuti nomor pesan di sequence diagram.
    public function login(Request $request): RedirectResponse
    {
        // 4: validate(request)
        $credentials = $this->validate($request);

        // 5-6: cekKredensial(email, password)
        if (! Auth::attempt($credentials, false)) {
            return back()
                ->withErrors([
                    'email' => 'Email atau password tidak sesuai.',
                ])
                ->onlyInput('email');
        }

        // 7: buatSesiLogin(akun)
        $request->session()->regenerate();
        $request->session()->forget('is_anonymous');

        // 8: redirect(role)
        $akun = Auth::user();
        if ($akun->isPsikolog()) {
            return redirect()->route('psikolog.dashboard');
        }
        if ($akun->isMahasiswa()) {
            return redirect()->route('home');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->withErrors([
                'email' => 'Peran akun tidak valid.',
            ]);
    }

    // UC-1.1 Login, alternatif [Masuk secara anonim].
    public function loginAnonymous(Request $request): RedirectResponse
    {
        // 13: markAnonymous()
        $this->markAnonymous($request);

        // 15: redirect(beranda)
        return redirect()->route('home');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function validate(Request $request): array
    {
        return $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);
    }

    private function markAnonymous(Request $request): void
    {
        // 14: buatSesiLogin(anonim), yaitu sesi baru tanpa akun
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('is_anonymous', true);
    }
}
