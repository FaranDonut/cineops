<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! in_array($user->role, $roles, true)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses ditolak untuk peran Anda.'], 403);
            }

            return $user->isKasir()
                ? redirect()->route('admin.dashboard')->with('error', 'Halaman tersebut khusus untuk peran Pembeli.')
                : redirect()->route('buyer.browse')->with('error', 'Akses ditolak. Area ini khusus untuk Kasir (Admin).');
        }

        return $next($request);
    }
}
