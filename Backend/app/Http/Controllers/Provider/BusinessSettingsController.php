<?php

namespace App\Http\Controllers\Provider;

use App\Domain\Plans\BusinessPlan;
use App\Http\Controllers\Controller;
use App\Support\WeeklySchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class BusinessSettingsController extends Controller
{
    private const GEOFENCE_BOUNDS = [
        'lat_min' => 19.879,
        'lat_max' => 19.907,
        'lng_min' => -97.131,
        'lng_max' => -97.088,
    ];

    public function branchSettings(Request $request, BusinessPlan $plan): Response
    {
        $userId = $request->session()->get('id_usuario');

        $branches = DB::table('sistem_sucursales as sucursales')
            ->join('sistem_negocios_usuarios as memberships', 'memberships.id_negocio', '=', 'sucursales.id_negocio')
            ->join('sistem_negocios as negocios', 'negocios.id_negocio', '=', 'sucursales.id_negocio')
            ->leftJoin('negocio_sucursal_configuracion as config', 'config.id_sucursal', '=', 'sucursales.id_sucursal')
            ->where('memberships.id_usuario', $userId)
            ->where('memberships.estatus', 'A')
            ->where('sucursales.estatus', 'A')
            ->orderBy('negocios.nombre')
            ->orderBy('sucursales.nombre')
            ->get([
                'sucursales.id_sucursal as id',
                'sucursales.nombre',
                'sucursales.direccion',
                'sucursales.telefono',
                'sucursales.codigo_postal',
                'sucursales.latitud',
                'sucursales.longitud',
                'sucursales.horario',
                'negocios.nombre as negocio',
                DB::raw('COALESCE(config.acepta_pedidos, true) as acepta_pedidos'),
                DB::raw('COALESCE(config.entrega_domicilio, false) as entrega_domicilio'),
                DB::raw('COALESCE(config.acepta_devoluciones, false) as acepta_devoluciones'),
                DB::raw('COALESCE(config.autoriza_pedidos_automaticamente, false) as autoriza_pedidos_automaticamente'),
                DB::raw('COALESCE(config.acepta_pedidos_programados, false) as acepta_pedidos_programados'),
                DB::raw('COALESCE(config.costo_envio, 0) as costo_envio'),
                DB::raw('COALESCE(config.pedido_minimo, 0) as pedido_minimo'),
            ])
            ->map(function ($branch): object {
                $branch->latitud = $branch->latitud !== null ? (float) $branch->latitud : null;
                $branch->longitud = $branch->longitud !== null ? (float) $branch->longitud : null;
                $schedule = WeeklySchedule::fromStored($branch->horario);
                $branch->horario = $schedule['texto'];
                $branch->horario_dias = $schedule['dias'];

                return $branch;
            });

        $businesses = DB::table('sistem_negocios_usuarios as memberships')
            ->join('sistem_negocios as negocios', 'negocios.id_negocio', '=', 'memberships.id_negocio')
            ->where('memberships.id_usuario', $userId)
            ->where('memberships.estatus', 'A')
            ->where('negocios.estatus', 'A')
            ->orderBy('negocios.nombre')
            ->get(['negocios.id_negocio as id', 'negocios.nombre', 'negocios.descripcion', 'negocios.id_tipo_negocio', 'negocios.logo_url', 'negocios.menu_imagen_url', 'negocios.slug']);

        $businessTypes = DB::table('catalo_tipos_negocio')
            ->where('estatus', 'A')
            ->orderBy('nombre')
            ->get(['id_tipo_negocio as id', 'nombre']);

        return Inertia::render('provider/branches/index', [
            'businesses' => $businesses,
            'businessTypes' => $businessTypes,
            'branches' => $branches,
            'ordersEnabled' => $plan->ordersEnabledForMember((int) $userId),
            'success' => session('success'),
        ]);
    }

    public function updateBranchSettings(Request $request, int $sucursal, BusinessPlan $plan): RedirectResponse
    {
        $userId = $request->session()->get('id_usuario');

        $owns = DB::table('sistem_sucursales as s')
            ->join('sistem_negocios_usuarios as m', 'm.id_negocio', '=', 's.id_negocio')
            ->where('s.id_sucursal', $sucursal)
            ->where('m.id_usuario', $userId)
            ->where('m.estatus', 'A')
            ->exists();

        abort_unless($owns, 404);

        $validated = $request->validate([
            'telefono' => ['nullable', 'string', 'max:15'],
            'direccion' => ['required', 'string'],
            'codigo_postal' => ['nullable', 'string', 'max:10'],
            'horario' => ['nullable', 'string', 'max:500'],
            'horario_dias' => ['nullable', 'array'],
            'horario_dias.*' => ['array', 'max:3'],
            'horario_dias.*.*' => ['array', 'size:2'],
            'horario_dias.*.*.*' => ['string', 'regex:/^([01]?\d|2[0-4]):[0-5]\d$/'],
            'latitud' => [
                'nullable', 'required_with:longitud', 'numeric',
                'between:'.self::GEOFENCE_BOUNDS['lat_min'].','.self::GEOFENCE_BOUNDS['lat_max'],
            ],
            'longitud' => [
                'nullable', 'required_with:latitud', 'numeric',
                'between:'.self::GEOFENCE_BOUNDS['lng_min'].','.self::GEOFENCE_BOUNDS['lng_max'],
            ],
            'acepta_pedidos' => ['sometimes', 'boolean'],
            'entrega_domicilio' => ['required', 'boolean'],
            'acepta_devoluciones' => ['sometimes', 'boolean'],
            'autoriza_pedidos_automaticamente' => ['sometimes', 'boolean'],
            'acepta_pedidos_programados' => ['sometimes', 'boolean'],
            'costo_envio' => ['required', 'numeric', 'min:0'],
            'pedido_minimo' => ['required', 'numeric', 'min:0'],
        ], [
            'latitud.between' => 'La ubicación debe estar dentro de la zona de Plan de Arroyos.',
            'longitud.between' => 'La ubicación debe estar dentro de la zona de Plan de Arroyos.',
        ]);

        $schedule = WeeklySchedule::toStored(
            array_key_exists('horario_dias', $validated) && is_array($validated['horario_dias']) ? $validated['horario_dias'] : null,
            $validated['horario'] ?? null,
        );

        // Los ajustes propios del módulo de pedidos solo se modifican cuando
        // el negocio lo tiene activo; si no, se conservan los valores actuales.
        $current = DB::table('negocio_sucursal_configuracion')->where('id_sucursal', $sucursal)->first();
        $businessId = (int) DB::table('sistem_sucursales')->where('id_sucursal', $sucursal)->value('id_negocio');

        if (! $plan->ordersEnabled($businessId)) {
            foreach (['acepta_pedidos' => true, 'acepta_devoluciones' => false, 'autoriza_pedidos_automaticamente' => false, 'acepta_pedidos_programados' => false] as $field => $default) {
                $validated[$field] = $current->{$field} ?? $default;
            }
        }

        DB::transaction(function () use ($sucursal, $validated, $schedule): void {
            DB::table('sistem_sucursales')->where('id_sucursal', $sucursal)->update([
                'telefono' => ($validated['telefono'] ?? null) ?: null,
                'direccion' => $validated['direccion'],
                'codigo_postal' => ($validated['codigo_postal'] ?? null) ?: null,
                'horario' => $schedule !== null ? json_encode($schedule, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) : null,
                'latitud' => $validated['latitud'] ?? null,
                'longitud' => $validated['longitud'] ?? null,
                'fecha_actualizacion' => now(),
            ]);

            DB::table('negocio_sucursal_configuracion')->updateOrInsert(
                ['id_sucursal' => $sucursal],
                [
                    'acepta_pedidos' => $validated['acepta_pedidos'],
                    'entrega_domicilio' => $validated['entrega_domicilio'],
                    'acepta_devoluciones' => $validated['acepta_devoluciones'],
                    'autoriza_pedidos_automaticamente' => $validated['autoriza_pedidos_automaticamente'],
                    'acepta_pedidos_programados' => $validated['acepta_pedidos_programados'],
                    'costo_envio' => $validated['costo_envio'],
                    'pedido_minimo' => $validated['pedido_minimo'],
                    'fecha_actualizacion' => now(),
                ],
            );
        });

        return back()->with('success', 'Configuración de la sucursal actualizada.');
    }

    public function updateBusiness(Request $request, int $negocio): RedirectResponse
    {
        $userId = $request->session()->get('id_usuario');

        $business = DB::table('sistem_negocios_usuarios as memberships')
            ->join('sistem_negocios as negocios', 'negocios.id_negocio', '=', 'memberships.id_negocio')
            ->where('memberships.id_negocio', $negocio)
            ->where('memberships.id_usuario', $userId)
            ->where('memberships.estatus', 'A')
            ->first(['negocios.id_negocio', 'negocios.logo_url']);

        abort_unless($business !== null, 404);

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string'],
            'id_tipo_negocio' => ['required', 'integer', 'exists:catalo_tipos_negocio,id_tipo_negocio'],
            'logo' => ['nullable', 'image', 'max:4096'],
        ]);

        $update = [
            'nombre' => $validated['nombre'],
            'descripcion' => $validated['descripcion'] ?? null,
            'id_tipo_negocio' => $validated['id_tipo_negocio'],
            'fecha_actualizacion' => now(),
        ];

        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('negocios', 'public');
            $update['logo_url'] = '/storage/'.$path;

            if ($business->logo_url && str_starts_with($business->logo_url, '/storage/')) {
                Storage::disk('public')->delete(substr($business->logo_url, strlen('/storage/')));
            }
        }

        DB::table('sistem_negocios')->where('id_negocio', $negocio)->update($update);

        return back()->with('success', 'Negocio actualizado.');
    }

    /** Foto del menú completo: alternativa a capturar producto por producto. */
    public function updateMenuImage(Request $request, int $negocio): RedirectResponse
    {
        $business = $this->ownedBusiness($request, $negocio);

        $validated = $request->validate([
            'menu' => ['required', 'image', 'max:4096'],
        ]);

        $path = $validated['menu']->store('menus', 'public');
        $this->deletePublicFile($business->menu_imagen_url);

        DB::table('sistem_negocios')->where('id_negocio', $negocio)->update([
            'menu_imagen_url' => '/storage/'.$path,
            'fecha_actualizacion' => now(),
        ]);

        return back()->with('success', 'Foto del menú actualizada.');
    }

    public function deleteMenuImage(Request $request, int $negocio): RedirectResponse
    {
        $business = $this->ownedBusiness($request, $negocio);
        $this->deletePublicFile($business->menu_imagen_url);

        DB::table('sistem_negocios')->where('id_negocio', $negocio)->update([
            'menu_imagen_url' => null,
            'fecha_actualizacion' => now(),
        ]);

        return back()->with('success', 'Foto del menú eliminada.');
    }

    /** Cartel imprimible con el QR de la ficha pública. */
    public function poster(Request $request, int $negocio): Response
    {
        $this->ownedBusiness($request, $negocio);

        $business = DB::table('sistem_negocios as negocios')
            ->join('catalo_tipos_negocio as tipos', 'tipos.id_tipo_negocio', '=', 'negocios.id_tipo_negocio')
            ->where('negocios.id_negocio', $negocio)
            ->first(['negocios.id_negocio as id', 'negocios.nombre', 'negocios.slug', 'negocios.logo_url', 'tipos.nombre as tipo']);

        return Inertia::render('provider/poster', [
            'business' => $business,
            'publicUrl' => url("/negocios/{$business->slug}"),
        ]);
    }

    private function ownedBusiness(Request $request, int $negocio): \stdClass
    {
        $business = DB::table('sistem_negocios_usuarios as memberships')
            ->join('sistem_negocios as negocios', 'negocios.id_negocio', '=', 'memberships.id_negocio')
            ->where('memberships.id_negocio', $negocio)
            ->where('memberships.id_usuario', $request->session()->get('id_usuario'))
            ->where('memberships.estatus', 'A')
            ->first(['negocios.id_negocio', 'negocios.menu_imagen_url']);

        abort_unless($business !== null, 404);

        return $business;
    }

    private function deletePublicFile(?string $url): void
    {
        if ($url && str_starts_with($url, '/storage/')) {
            Storage::disk('public')->delete(substr($url, strlen('/storage/')));
        }
    }
}
