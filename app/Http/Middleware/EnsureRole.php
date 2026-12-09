<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(
        Request $request,
        Closure $next,
        string $role
    ): Response
    {
        $akun = Auth::user();
        if ($akun) {
            if ($akun->peran !== $role) {
                abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
            }
        }
        elseif ($request->session()->get('is_anonymous') === true) {
            if ($role !== 'mahasiswa') {
                abort(403, 'Mode anonim tidak dapat mengakses halaman ini.');
            }
        }
        else {
            return redirect()->route('login');
        }
        $response = $next($request);
        $response->headers->set(
            'Cache-Control',
            'no-store, private'
        );
        return $response;
    }
}