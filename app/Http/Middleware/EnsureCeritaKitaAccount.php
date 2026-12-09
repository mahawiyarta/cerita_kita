<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Dikerjakan oleh: Asha
class EnsureCeritaKitaAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $account = $request->user();
        abort_unless($account instanceof \Illuminate\Database\Eloquent\Model && $account->getTable() === 'akun_pengguna', 403);

        return $next($request);
    }
}
