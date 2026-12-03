<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\GenericUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResolveBroadcastAuthUser
{
    /**
     * Mercadi-yos authenticates via a plain `id_usuario` session value instead of
     * Laravel's Auth guards, but the broadcasting auth endpoint requires
     * `$request->user()` to resolve for private/presence channels. This bridges
     * the two so channel authorization callbacks receive a real user.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $userId = $request->session()->get('id_usuario');

        if ($userId) {
            Auth::setUser(new GenericUser(['id' => $userId]));
        }

        return $next($request);
    }
}
