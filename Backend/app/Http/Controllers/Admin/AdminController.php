<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/index', [
            'businesses' => DB::table('sistem_negocios as negocios')
                ->join('catalo_tipos_negocio as tipos', 'tipos.id_tipo_negocio', '=', 'negocios.id_tipo_negocio')
                ->orderBy('negocios.nombre')
                ->paginate(10, [
                    'negocios.id_negocio as id',
                    'negocios.nombre',
                    'negocios.slug',
                    'negocios.estatus',
                    'negocios.fecha_creacion',
                    'tipos.nombre as tipo',
                ], 'business_page')
                ->withQueryString(),
            'events' => DB::table('guia_contenidos')
                ->where('tipo', 'evento')
                ->orderByRaw('CASE WHEN fecha_inicio IS NULL THEN 1 ELSE 0 END')
                ->orderByDesc('fecha_inicio')
                ->orderByDesc('fecha_creacion')
                ->paginate(10, [
                    'id',
                    'titulo',
                    'slug',
                    'estado',
                    'fecha_inicio',
                    'fecha_fin',
                    'fecha_creacion',
                ], 'event_page')
                ->withQueryString(),
            'pendingSubmissions' => DB::table('guia_envios_comunitarios')
                ->where('estado', 'pendiente')
                ->count(),
        ]);
    }
}
