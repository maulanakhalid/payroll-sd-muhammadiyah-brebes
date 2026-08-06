<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFaceIdRegistered
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (in_array($user->role, ['guru', 'kepsek'], true) && ! $user->guru?->hasFaceId()) {
            return redirect()->route('guru.face-id.create');
        }

        return $next($request);
    }
}
