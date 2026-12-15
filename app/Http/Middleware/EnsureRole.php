<?php

namespace App\Http\Middleware;

use App\Support\PosSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! PosSession::check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Silakan masuk terlebih dahulu.'], 401);
            }

            return redirect()->route('login');
        }

        if (! empty($roles) && ! in_array(PosSession::role(), $roles, true)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses ditolak untuk peran Anda.'], 403);
            }

            return PosSession::isKasir()
                ? redirect()->route('admin.dashboard')->with('error', 'Halaman tersebut khusus untuk peran Pembeli.')
                : redirect()->route('buyer.browse')->with('error', 'Akses ditolak. Area ini khusus untuk Kasir (Admin).');
        }

        return $next($request);
    }
}
