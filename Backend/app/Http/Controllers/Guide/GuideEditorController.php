<?php

namespace App\Http\Controllers\Guide;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveGuideContentRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class GuideEditorController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('guide/editor/index', [
            'entries' => DB::table('guia_contenidos')
                ->orderByDesc('fecha_actualizacion')
                ->orderByDesc('fecha_creacion')
                ->limit(100)
                ->get(['id', 'tipo', 'slug', 'titulo', 'estado', 'fecha_actualizacion', 'publicado_en']),
            'submissions' => DB::table('guia_envios_comunitarios')
                ->orderBy('fecha_creacion')
                ->where('estado', 'pendiente')
                ->limit(100)
                ->get([
                    'id',
                    'categoria',
                    'titulo',
                    'contenido',
                    'ubicacion',
                    'fecha_inicio',
                    'fecha_fin',
                    'contacto_nombre',
                    'contacto_correo',
                    'contacto_telefono',
                    'fecha_creacion',
                ]),
            'isAdmin' => DB::table('auth_usuario_roles as usuario_roles')
                ->join('auth_roles as roles', 'roles.id_rol', '=', 'usuario_roles.id_rol')
                ->where('usuario_roles.id_usuario', session('id_usuario'))
                ->where('roles.codigo', 'ADMIN')
                ->where('roles.estatus', 'A')
                ->exists(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('guide/editor/form', ['entry' => null]);
    }

    public function edit(int $contenido): Response
    {
        $entry = DB::table('guia_contenidos')->where('id', $contenido)->first();
        abort_unless($entry !== null, 404);

        return Inertia::render('guide/editor/form', ['entry' => $entry]);
    }

    public function store(SaveGuideContentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $userId = (int) $request->session()->get('id_usuario');
        $now = now();

        DB::table('guia_contenidos')->insert([
            ...$this->contentValues($data, $userId, $now),
            'id_usuario_creacion' => $userId,
            'fecha_creacion' => $now,
        ]);

        return to_route('guide.editor.index')->with('success', 'El contenido fue guardado.');
    }

    public function update(SaveGuideContentRequest $request, int $contenido): RedirectResponse
    {
        $entry = DB::table('guia_contenidos')->where('id', $contenido)->first();
        abort_unless($entry !== null, 404);

        $data = $request->validated();
        $userId = (int) $request->session()->get('id_usuario');

        DB::table('guia_contenidos')
            ->where('id', $contenido)
            ->update([
                ...$this->contentValues($data, $userId, now(), $contenido, $entry->publicado_en),
                'id_usuario_actualizacion' => $userId,
                'fecha_actualizacion' => now(),
            ]);

        return to_route('guide.editor.index')->with('success', 'El contenido fue actualizado.');
    }

    public function approveSubmission(Request $request, int $envio): RedirectResponse
    {
        $editorId = (int) $request->session()->get('id_usuario');

        DB::transaction(function () use ($envio, $editorId): void {
            $submission = DB::table('guia_envios_comunitarios')
                ->where('id', $envio)
                ->lockForUpdate()
                ->first();

            abort_unless($submission !== null, 404);
            abort_unless($submission->estado === 'pendiente', 409, 'Este envío ya fue revisado.');

            $now = now();
            $contentId = DB::table('guia_contenidos')->insertGetId([
                'tipo' => 'tablon',
                'slug' => $this->uniqueSlug($submission->titulo),
                'titulo' => $submission->titulo,
                'resumen' => Str::limit($submission->contenido, 320, ''),
                'contenido' => $submission->contenido,
                'direccion' => $submission->ubicacion,
                'fecha_inicio' => $submission->fecha_inicio,
                'fecha_fin' => $submission->fecha_fin,
                'vence_en' => $submission->fecha_fin ?? $now->copy()->addDays(30),
                'estado' => 'publicado',
                'publicado_en' => $now,
                'id_usuario_creacion' => $editorId,
                'fecha_creacion' => $now,
            ]);

            DB::table('guia_envios_comunitarios')
                ->where('id', $envio)
                ->update([
                    'estado' => 'aprobado',
                    'id_editor_revision' => $editorId,
                    'fecha_revision' => $now,
                    'id_contenido_publicado' => $contentId,
                    'fecha_actualizacion' => $now,
                ]);
        });

        return to_route($this->managementRoute($editorId))->with('success', 'El aviso fue aprobado y publicado.');
    }

    public function rejectSubmission(Request $request, int $envio): RedirectResponse
    {
        $validated = $request->validate([
            'nota_revision' => ['required', 'string', 'max:1000'],
        ]);

        $updated = DB::table('guia_envios_comunitarios')
            ->where('id', $envio)
            ->where('estado', 'pendiente')
            ->update([
                'estado' => 'rechazado',
                'nota_revision' => $validated['nota_revision'],
                'id_editor_revision' => (int) $request->session()->get('id_usuario'),
                'fecha_revision' => now(),
                'fecha_actualizacion' => now(),
            ]);

        abort_unless($updated === 1, 409, 'Este envío ya fue revisado o no existe.');

        return to_route($this->managementRoute((int) $request->session()->get('id_usuario')))
            ->with('success', 'El aviso fue rechazado.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function contentValues(
        array $data,
        int $userId,
        mixed $now,
        ?int $existingId = null,
        mixed $existingPublishedAt = null,
    ): array {
        $publish = (bool) ($data['publicar'] ?? false);

        return [
            'tipo' => $data['tipo'],
            'slug' => $this->uniqueSlug($data['titulo'], $existingId),
            'titulo' => $data['titulo'],
            'resumen' => $data['resumen'] ?? null,
            'contenido' => $data['contenido'] ?? null,
            'imagen_url' => $data['imagen_url'] ?? null,
            'direccion' => $data['direccion'] ?? null,
            'telefono' => $data['telefono'] ?? null,
            'whatsapp' => $data['whatsapp'] ?? null,
            'latitud' => $data['latitud'] ?? null,
            'longitud' => $data['longitud'] ?? null,
            'fecha_inicio' => $data['fecha_inicio'] ?? null,
            'fecha_fin' => $data['fecha_fin'] ?? null,
            'vence_en' => $data['vence_en'] ?? null,
            'fuente' => $data['fuente'] ?? null,
            'fuente_url' => $data['fuente_url'] ?? null,
            'estado' => $publish ? 'publicado' : 'borrador',
            'publicado_en' => $publish ? ($existingPublishedAt ?? $now) : null,
            'verificado_en' => ($data['verificar'] ?? false) ? $now : null,
            'id_usuario_actualizacion' => $userId,
            'fecha_actualizacion' => $now,
        ];
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'contenido';
        $slug = $base;
        $suffix = 2;

        while (DB::table('guia_contenidos')
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    private function managementRoute(int $userId): string
    {
        $isAdmin = DB::table('auth_usuario_roles as usuario_roles')
            ->join('auth_roles as roles', 'roles.id_rol', '=', 'usuario_roles.id_rol')
            ->where('usuario_roles.id_usuario', $userId)
            ->where('roles.codigo', 'ADMIN')
            ->where('roles.estatus', 'A')
            ->exists();

        return $isAdmin ? 'admin.index' : 'guide.editor.index';
    }
}
