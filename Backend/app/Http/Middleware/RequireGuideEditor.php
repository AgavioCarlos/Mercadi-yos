<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RequireGuideEditor
{
    public function handle(Request $request, Closure $next): Response
    {
        $userId = $request->session()->get('id_usuario');

        if (! $userId) {
            return to_route('login');
        }

        $canManageGuide = DB::table('auth_usuario_roles as usuario_roles')
            ->join('auth_roles as roles', 'roles.id_rol', '=', 'usuario_roles.id_rol')
            ->where('usuario_roles.id_usuario', $userId)
            ->whereIn('roles.codigo', ['EDITOR', 'ADMIN'])
            ->where('roles.estatus', 'A')
            ->exists();

        abort_unless($canManageGuide, 403);

        return $next($request);
    }
}
