<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RequireClient
{
    public function handle(Request $request, Closure $next): Response
    {
        $isClient = DB::table('auth_usuario_roles as usuario_roles')
            ->join('auth_roles as roles', 'roles.id_rol', '=', 'usuario_roles.id_rol')
            ->where('usuario_roles.id_usuario', $request->session()->get('id_usuario'))
            ->where('roles.codigo', 'CLIENTE')
            ->where('roles.estatus', 'A')
            ->exists();

        if (! $isClient) {
            return to_route('dashboard');
        }

        return $next($request);
    }
}
