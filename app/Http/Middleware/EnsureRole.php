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

        if (! $user || ! in_array($user->role, $roles, true)) {
            abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }

        if (in_array($user->role, ['guru', 'kepsek'], true) && ! $user->guru()->exists()) {
            abort(403, 'Profil pegawai untuk akun ini belum tersedia.');
        }

        return $next($request);
    }
}
