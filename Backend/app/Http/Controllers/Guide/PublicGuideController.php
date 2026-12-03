<?php

namespace App\Http\Controllers\Guide;

use App\Domain\Businesses\BusinessNotices;
use App\Domain\Weather\OpenWeatherService;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommunitySubmissionRequest;
use App\Support\WeeklySchedule;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PublicGuideController extends Controller
{
    private const SECTIONS = [
        'hoy' => [
            'title' => 'Hoy en el pueblo',
            'description' => 'Negocios, oficios, actividades y avisos para estar al tanto de la comunidad.',
            'types' => ['evento', 'oferta', 'tablon'],
        ],
        'visita' => [
            'title' => 'Explora y visita',
            'description' => 'Lugares, rutas, actividades, hospedaje y transportes para conocer la zona.',
            'types' => ['lugar', 'ruta', 'actividad', 'hospedaje', 'transporte'],
        ],
        'cultura' => [
            'title' => 'Nuestra cultura',
            'description' => 'Fiestas, tradiciones, historia, personajes y gastronomía local.',
            'types' => ['fiesta', 'historia', 'personaje', 'gastronomia'],
        ],
    ];

    public function __construct(
        private readonly OpenWeatherService $weatherService,
    ) {}

    public function home(BusinessNotices $notices): Response
    {
        $businesses = DB::table('sistem_negocios as negocios')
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
                $schedule = WeeklySchedule::fromStored($business->horario);
                $business->horario = $schedule['texto'];
                $business->horario_dias = $schedule['dias'];

                return $business;
            });

        $currentNotices = $notices->current($businesses->pluck('id'));
        $businesses = $businesses->map(function (object $business) use ($currentNotices): object {
            $business->aviso = $currentNotices->get($business->id);

            return $business;
        });

        return Inertia::render('home', [
            'businesses' => $businesses,
            'businessTypes' => DB::table('catalo_tipos_negocio')
                ->where('estatus', 'A')
                ->orderBy('nombre')
                ->get(['id_tipo_negocio as id', 'nombre']),
            'todayEntries' => $this->publishedEntries(['evento', 'oferta'], 4),
            'boardEntries' => $this->publishedEntries(['tablon'], 3),
        ]);
    }

    public function section(string $section): Response
    {
        abort_unless(isset(self::SECTIONS[$section]), 404);
        $definition = self::SECTIONS[$section];

        return Inertia::render('guide/section', [
            'section' => $section,
            'title' => $definition['title'],
            'description' => $definition['description'],
            'entries' => $this->publishedEntries($definition['types']),
            'weather' => $section === 'hoy' ? $this->weatherService->getForecast() : null,
        ]);
    }

    public function today(): Response
    {
        return $this->section('hoy');
    }

    public function visit(): Response
    {
        return $this->section('visita');
    }

    public function culture(): Response
    {
        return $this->section('cultura');
    }

    public function show(string $slug): Response
    {
        $entry = $this->publishedContent()
            ->whereIn('tipo', ['evento', 'oferta', 'tablon', 'lugar', 'ruta', 'actividad', 'hospedaje', 'transporte', 'fiesta', 'historia', 'personaje', 'gastronomia'])
            ->where('slug', $slug)
            ->first($this->publicColumns());

        abort_unless($entry !== null, 404);

        return Inertia::render('guide/show', ['entry' => $entry]);
    }

    public function board(): Response
    {
        return Inertia::render('guide/board', [
            'entries' => $this->publishedEntries(['tablon'], 50),
            'success' => session('success'),
        ]);
    }

    public function submitToBoard(StoreCommunitySubmissionRequest $request): RedirectResponse
    {
        $submission = $request->validated();
        unset($submission['consentimiento']);

        DB::table('guia_envios_comunitarios')->insert([
            ...$submission,
            'consentimiento_en' => now(),
            'estado' => 'pendiente',
            'fecha_creacion' => now(),
        ]);

        return to_route('guide.board')->with('success', 'Gracias. Tu aviso quedó pendiente de revisión antes de publicarse.');
    }

    /**
     * @param  list<string>  $types
     * @return Collection<int, \stdClass>
     */
    private function publishedEntries(array $types, int $limit = 50): Collection
    {
        return $this->publishedContent()
            ->whereIn('tipo', $types)
            ->orderByRaw('CASE WHEN fecha_inicio IS NULL THEN 1 ELSE 0 END')
            ->orderBy('fecha_inicio')
            ->orderByDesc('fecha_creacion')
            ->limit($limit)
            ->get($this->publicColumns());
    }

    private function publishedContent(): Builder
    {
        return DB::table('guia_contenidos')
            ->where('estado', 'publicado')
            ->where(function ($query): void {
                $query->whereNull('publicado_en')
                    ->orWhere('publicado_en', '<=', now());
            })
            ->where(function ($query): void {
                $query->whereNull('vence_en')
                    ->orWhere('vence_en', '>', now());
            })
            ->where(function ($query): void {
                $query->whereNull('fecha_fin')
                    ->orWhere('fecha_fin', '>=', now());
            });
    }

    /** @return list<string> */
    private function publicColumns(): array
    {
        return [
            'id',
            'tipo',
            'slug',
            'titulo',
            'resumen',
            'contenido',
            'imagen_url',
            'direccion',
            'latitud',
            'longitud',
            'telefono',
            'whatsapp',
            'fecha_inicio',
            'fecha_fin',
            'vence_en',
            'fuente',
            'fuente_url',
            'verificado_en',
        ];
    }
}
