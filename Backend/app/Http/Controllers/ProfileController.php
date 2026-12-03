<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function show(Request $request): Response
    {
        $userId = $request->session()->get('id_usuario');

        $user = DB::table('sistem_personas as personas')
            ->join('auth_usuarios as usuarios', 'usuarios.id_persona', '=', 'personas.id_persona')
            ->where('usuarios.id_usuario', $userId)
            ->first([
                'personas.nombre',
                'personas.apellido_paterno',
                'personas.telefono',
                'personas.correo',
                'usuarios.usuario',
            ]);

        $role = DB::table('auth_usuario_roles as usuario_roles')
            ->join('auth_roles as roles', 'roles.id_rol', '=', 'usuario_roles.id_rol')
            ->where('usuario_roles.id_usuario', $userId)
            ->where('roles.estatus', 'A')
            ->value('roles.codigo');

        $addresses = DB::table('clien_direcciones')
            ->where('id_usuario', $userId)
            ->where('estatus', 'A')
            ->orderByDesc('es_principal')
            ->orderBy('id_direccion')
            ->get([
                'id_direccion as id',
                'alias',
                'calle',
                'numero_exterior',
                'numero_interior',
                'colonia',
                'codigo_postal',
                'ciudad',
                'estado',
                'referencias',
                'es_principal',
            ]);

        return Inertia::render('profile/show', [
            'user' => $user,
            'role' => $role,
            'addresses' => $addresses,
            'orders' => $role === 'CLIENTE' ? $this->orders($userId) : null,
            'success' => session('success'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $userId = $request->session()->get('id_usuario');

        $personId = DB::table('auth_usuarios')->where('id_usuario', $userId)->value('id_persona');

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'apellido_paterno' => ['nullable', 'string', 'max:100'],
            'telefono' => ['nullable', 'string', 'max:15', Rule::unique('sistem_personas', 'telefono')->ignore($personId, 'id_persona')],
            'correo' => ['required', 'email', 'max:150', Rule::unique('sistem_personas', 'correo')->ignore($personId, 'id_persona')],
            'usuario' => ['nullable', 'string', 'max:50', 'alpha_dash', Rule::unique('auth_usuarios', 'usuario')->ignore($userId, 'id_usuario')],
        ]);

        DB::transaction(function () use ($personId, $userId, $validated): void {
            DB::table('sistem_personas')->where('id_persona', $personId)->update([
                'nombre' => $validated['nombre'],
                'apellido_paterno' => $validated['apellido_paterno'] ?? null,
                'telefono' => $validated['telefono'] ?: null,
                'correo' => $validated['correo'],
                'fecha_actualizacion' => now(),
            ]);

            DB::table('auth_usuarios')->where('id_usuario', $userId)->update([
                'usuario' => $validated['usuario'] ?: null,
                'fecha_actualizacion' => now(),
            ]);
        });

        return back()->with('success', 'Tu información fue actualizada.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $userId = $request->session()->get('id_usuario');

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $currentHash = DB::table('auth_usuarios')->where('id_usuario', $userId)->value('contrasena');

        if (! Hash::check($validated['current_password'], $currentHash)) {
            return back()->withErrors(['current_password' => 'La contraseña actual no es correcta.']);
        }

        DB::table('auth_usuarios')->where('id_usuario', $userId)->update([
            'contrasena' => Hash::make($validated['password']),
            'fecha_actualizacion' => now(),
        ]);

        return back()->with('success', 'Tu contraseña fue actualizada.');
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        $userId = $request->session()->get('id_usuario');

        $validated = $request->validate([
            'alias' => ['nullable', 'string', 'max:50'],
            'calle' => ['required', 'string', 'max:150'],
            'numero_exterior' => ['nullable', 'string', 'max:10'],
            'numero_interior' => ['nullable', 'string', 'max:10'],
            'colonia' => ['nullable', 'string', 'max:100'],
            'codigo_postal' => ['nullable', 'string', 'max:10'],
            'ciudad' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', 'string', 'max:100'],
            'referencias' => ['nullable', 'string', 'max:500'],
            'es_principal' => ['nullable', 'boolean'],
        ]);

        $hasAddresses = DB::table('clien_direcciones')
            ->where('id_usuario', $userId)
            ->where('estatus', 'A')
            ->exists();

        $esPrincipal = ! empty($validated['es_principal']) || ! $hasAddresses;

        DB::transaction(function () use ($userId, $validated, $esPrincipal): void {
            if ($esPrincipal) {
                DB::table('clien_direcciones')
                    ->where('id_usuario', $userId)
                    ->update(['es_principal' => false]);
            }

            DB::table('clien_direcciones')->insert([
                'id_usuario' => $userId,
                'alias' => $validated['alias'] ?: null,
                'calle' => $validated['calle'],
                'numero_exterior' => $validated['numero_exterior'] ?: null,
                'numero_interior' => $validated['numero_interior'] ?: null,
                'colonia' => $validated['colonia'] ?: null,
                'codigo_postal' => $validated['codigo_postal'] ?: null,
                'ciudad' => $validated['ciudad'] ?: null,
                'estado' => $validated['estado'] ?: null,
                'referencias' => $validated['referencias'] ?: null,
                'es_principal' => $esPrincipal,
                'estatus' => 'A',
                'fecha_creacion' => now(),
            ]);
        });

        return back()->with('success', 'Dirección agregada correctamente.');
    }

    public function setDefaultAddress(Request $request, int $direccion): RedirectResponse
    {
        $userId = $request->session()->get('id_usuario');

        $exists = DB::table('clien_direcciones')
            ->where('id_direccion', $direccion)
            ->where('id_usuario', $userId)
            ->where('estatus', 'A')
            ->exists();

        abort_unless($exists, 404);

        DB::transaction(function () use ($userId, $direccion): void {
            DB::table('clien_direcciones')
                ->where('id_usuario', $userId)
                ->update(['es_principal' => false]);

            DB::table('clien_direcciones')
                ->where('id_direccion', $direccion)
                ->where('id_usuario', $userId)
                ->update([
                    'es_principal' => true,
                    'fecha_actualizacion' => now(),
                ]);
        });

        return back()->with('success', 'Dirección principal actualizada.');
    }

    public function deleteAddress(Request $request, int $direccion): RedirectResponse
    {
        $userId = $request->session()->get('id_usuario');

        $address = DB::table('clien_direcciones')
            ->where('id_direccion', $direccion)
            ->where('id_usuario', $userId)
            ->where('estatus', 'A')
            ->first();

        abort_unless($address !== null, 404);

        DB::transaction(function () use ($userId, $address): void {
            DB::table('clien_direcciones')
                ->where('id_direccion', $address->id_direccion)
                ->update([
                    'estatus' => 'I',
                    'es_principal' => false,
                    'fecha_actualizacion' => now(),
                ]);

            if ($address->es_principal) {
                $next = DB::table('clien_direcciones')
                    ->where('id_usuario', $userId)
                    ->where('estatus', 'A')
                    ->orderBy('id_direccion')
                    ->first();

                if ($next) {
                    DB::table('clien_direcciones')
                        ->where('id_direccion', $next->id_direccion)
                        ->update([
                            'es_principal' => true,
                            'fecha_actualizacion' => now(),
                        ]);
                }
            }
        });

        return back()->with('success', 'Dirección eliminada correctamente.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function orders(int $userId): array
    {
        $pedidos = DB::table('pedido_pedidos as pedidos')
            ->join('sistem_negocios as negocios', 'negocios.id_negocio', '=', 'pedidos.id_negocio')
            ->join('sistem_sucursales as sucursales', 'sucursales.id_sucursal', '=', 'pedidos.id_sucursal')
            ->where('pedidos.id_usuario', $userId)
            ->orderByDesc('pedidos.fecha_creacion')
            ->get([
                'pedidos.id_pedido as id',
                'negocios.nombre as negocio',
                'negocios.slug as negocio_slug',
                'sucursales.nombre as sucursal',
                'pedidos.estatus_pedido as estatus',
                'pedidos.tipo_entrega',
                'pedidos.direccion_entrega',
                'pedidos.total',
                'pedidos.fecha_creacion as fecha',
            ]);

        $itemsByPedido = DB::table('pedido_pedidos_detalle as detalle')
            ->join('produc_productos as productos', 'productos.id_producto', '=', 'detalle.id_producto')
            ->whereIn('detalle.id_pedido', $pedidos->pluck('id'))
            ->get(['detalle.id_pedido', 'productos.nombre', 'detalle.cantidad', 'detalle.precio_unitario', 'detalle.subtotal'])
            ->groupBy('id_pedido');

        return $pedidos->map(fn ($pedido): array => [
            'id' => $pedido->id,
            'negocio' => $pedido->negocio,
            'negocio_slug' => $pedido->negocio_slug,
            'sucursal' => $pedido->sucursal,
            'estatus' => $pedido->estatus,
            'tipo_entrega' => $pedido->tipo_entrega,
            'direccion_entrega' => $pedido->direccion_entrega,
            'total' => $pedido->total,
            'fecha' => $pedido->fecha,
            'items' => ($itemsByPedido[$pedido->id] ?? collect())->map(fn ($item): array => [
                'nombre' => $item->nombre,
                'cantidad' => $item->cantidad,
                'precio_unitario' => $item->precio_unitario,
                'subtotal' => $item->subtotal,
            ])->values()->all(),
        ])->values()->all();
    }
}
