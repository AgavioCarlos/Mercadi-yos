<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireSessionUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('id_usuario')) {
            return to_route('login');
        }

        return $next($request);
    }
}
