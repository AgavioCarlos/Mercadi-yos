<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function login(): Response
    {
        return Inertia::render('auth/login', [
            'success' => session('success'),
        ]);
    }

    public function registration(): Response
    {
        return Inertia::render('auth/register');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = DB::table('auth_usuarios as usuarios')
            ->join('sistem_personas as personas', 'personas.id_persona', '=', 'usuarios.id_persona')
            ->where(function ($query) use ($validated): void {
                $query->where('personas.correo', $validated['login'])
                    ->orWhere('usuarios.usuario', $validated['login']);
            })
            ->where('usuarios.estatus', 'A')
            ->select('usuarios.id_usuario', 'usuarios.contrasena')
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->contrasena)) {
            return back()->withErrors(['login' => 'El usuario/correo o la contraseña no son correctos.'])->onlyInput('login');
        }

        $request->session()->regenerate();
        $request->session()->put('id_usuario', $user->id_usuario);

        $role = DB::table('auth_usuario_roles as usuario_roles')
            ->join('auth_roles as roles', 'roles.id_rol', '=', 'usuario_roles.id_rol')
            ->where('usuario_roles.id_usuario', $user->id_usuario)
            ->where('roles.estatus', 'A')
            ->orderByRaw("CASE roles.codigo WHEN 'ADMIN' THEN 1 WHEN 'PROVEEDOR' THEN 2 WHEN 'EDITOR' THEN 3 ELSE 4 END")
            ->value('roles.codigo');

        return match ($role) {
            'ADMIN' => to_route('admin.index'),
            'PROVEEDOR' => to_route('dashboard'),
            'EDITOR' => to_route('guide.editor.index'),
            default => to_route('home'),
        };
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }
}
