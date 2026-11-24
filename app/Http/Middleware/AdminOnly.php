<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Hanya pengguna dengan role admin yang boleh mengakses panel /admin. */
class AdminOnly
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Halaman ini khusus admin.');
        }
        return $next($request);
    }
}
