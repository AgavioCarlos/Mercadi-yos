<?php

namespace App\Http\Controllers;

use App\Domain\Businesses\BusinessNotices;
use App\Domain\Insights\BusinessInsights;
use App\Domain\Orders\Actions\GetPendingOrders;
use App\Domain\Plans\BusinessPlan;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(GetPendingOrders $getPendingOrders, BusinessPlan $plan, BusinessInsights $insights, BusinessNotices $notices): Response
    {
        $userId = session('id_usuario');
        $role = DB::table('auth_usuario_roles as usuario_roles')
            ->join('auth_roles as roles', 'roles.id_rol', '=', 'usuario_roles.id_rol')
            ->where('usuario_roles.id_usuario', $userId)
            ->where('roles.estatus', 'A')
            ->value('roles.codigo');

        if ($role === 'PROVEEDOR') {
            $ordersEnabled = $plan->ordersEnabledForMember((int) $userId);
            $pendingOrders = $ordersEnabled ? $getPendingOrders->execute((int) $userId) : [];

            $businesses = DB::table('sistem_negocios_usuarios as memberships')
                ->join('sistem_negocios as negocios', 'negocios.id_negocio', '=', 'memberships.id_negocio')
                ->where('memberships.id_usuario', $userId)
                ->where('memberships.estatus', 'A')
                ->where('negocios.estatus', 'A')
                ->get(['negocios.id_negocio as id', 'negocios.nombre', 'negocios.descripcion', 'negocios.logo_url', 'negocios.slug']);

            $businessIds = $businesses->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
            $summary = $insights->summary($businessIds);
            $currentNotices = $notices->current($businessIds);

            $businesses = $businesses->map(function (object $business) use ($plan, $summary, $currentNotices): object {
                $limits = $plan->limits((int) $business->id);
                $business->plan = $limits['plan'];
                $business->max_productos = $limits['max_productos'];
                $business->productos_usados = DB::table('produc_productos')
                    ->where('id_negocio', $business->id)
                    ->where('estatus', 'A')
                    ->where('oculto_por_plan', false)
                    ->count();
                $business->estadisticas = $summary[(int) $business->id] ?? null;
                $business->aviso = $currentNotices->get($business->id);

                return $business;
            });

            return Inertia::render('provider/dashboard', [
                'ordersEnabled' => $ordersEnabled,
                'provider' => DB::table('sistem_personas as personas')
                    ->join('auth_usuarios as usuarios', 'usuarios.id_persona', '=', 'personas.id_persona')
                    ->where('usuarios.id_usuario', $userId)
                    ->first(['personas.nombre', 'personas.apellido_paterno']),
                'businesses' => $businesses,
                'stats' => [
                    'views7' => collect($summary)->sum(fn (array $data): int => $data['d7']['vista']),
                    'branches' => DB::table('sistem_sucursales as sucursales')
                        ->join('sistem_negocios_usuarios as memberships', 'memberships.id_negocio', '=', 'sucursales.id_negocio')
                        ->where('memberships.id_usuario', $userId)
                        ->where('memberships.estatus', 'A')
                        ->where('sucursales.estatus', 'A')
                        ->count(),
                    'products' => DB::table('produc_productos as productos')
                        ->join('sistem_negocios_usuarios as memberships', 'memberships.id_negocio', '=', 'productos.id_negocio')
                        ->where('memberships.id_usuario', $userId)
                        ->where('memberships.estatus', 'A')
                        ->where('productos.estatus', 'A')
                        ->count(),
                    'orders' => count($pendingOrders),
                ],
                'pendingOrders' => $pendingOrders,
            ]);
        }

        return Inertia::render('home', [
            'businesses' => DB::table('sistem_negocios as negocios')
                ->join('catalo_tipos_negocio as tipos', 'tipos.id_tipo_negocio', '=', 'negocios.id_tipo_negocio')
                ->leftJoin('sistem_sucursales as sucursales', function ($join): void {
                    $join->on('sucursales.id_negocio', '=', 'negocios.id_negocio')
                        ->where('sucursales.estatus', 'A');
                })
                ->where('negocios.estatus', 'A')
                ->select([
                    'negocios.id_negocio as id',
                    'negocios.nombre',
                    'negocios.descripcion',
                    'negocios.logo_url',
                    'negocios.slug',
                    'negocios.id_tipo_negocio',
                    'tipos.nombre as tipo',
                    'sucursales.id_sucursal',
                    'sucursales.nombre as sucursal',
                    'sucursales.direccion',
                    'sucursales.codigo_postal',
                    'sucursales.telefono',
                    'sucursales.horario',
                    'sucursales.latitud',
                    'sucursales.longitud',
                ])
                ->orderBy('negocios.nombre')
                ->get()
                ->map(function ($business): object {
                    $business->latitud = $business->latitud !== null ? (float) $business->latitud : null;
                    $business->longitud = $business->longitud !== null ? (float) $business->longitud : null;

                    if ($business->horario !== null) {
                        if (is_string($business->horario)) {
                            $decoded = json_decode($business->horario, true);
                            $business->horario = is_array($decoded) && isset($decoded['texto']) ? $decoded['texto'] : $business->horario;
                        } elseif (is_array($business->horario) && isset($business->horario['texto'])) {
                            $business->horario = $business->horario['texto'];
                        }
                    }

                    return $business;
                }),
            'businessTypes' => DB::table('catalo_tipos_negocio')
                ->where('estatus', 'A')
                ->orderBy('nombre')
                ->get(['id_tipo_negocio as id', 'nombre']),
            'userName' => DB::table('sistem_personas as personas')
                ->join('auth_usuarios as usuarios', 'usuarios.id_persona', '=', 'personas.id_persona')
                ->where('usuarios.id_usuario', $userId)
                ->value('personas.nombre'),
        ]);
    }
}
