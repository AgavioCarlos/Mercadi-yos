<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Aviso del día: un mensaje corto con vigencia que se muestra en la ficha. */
class BusinessNoticeController extends Controller
{
    public function store(Request $request, int $negocio): RedirectResponse
    {
        $this->authorizeBusiness($request, $negocio);

        $validated = $request->validate([
            'texto' => ['required', 'string', 'max:140'],
            'tipo' => ['required', Rule::in(['I', 'C'])],
            'duracion' => ['required', Rule::in(['hoy', '24h', '3d'])],
        ], [
            'texto.max' => 'El aviso puede tener hasta 140 caracteres.',
        ]);

        $now = now(config('modulos.zona_horaria'));
        $expiresAt = match ($validated['duracion']) {
            '24h' => $now->addDay(),
            '3d' => $now->addDays(3),
            default => $now->endOfDay(),
        };

        DB::table('negocio_avisos')->updateOrInsert(
            ['id_negocio' => $negocio],
            [
                'texto' => trim($validated['texto']),
                'tipo' => $validated['tipo'],
                'vence_en' => $expiresAt,
                'id_usuario_creacion' => $request->session()->get('id_usuario'),
                'fecha_actualizacion' => now(),
            ],
        );

        return back()->with('success', 'Aviso publicado en tu ficha.');
    }

    public function destroy(Request $request, int $negocio): RedirectResponse
    {
        $this->authorizeBusiness($request, $negocio);

        DB::table('negocio_avisos')->where('id_negocio', $negocio)->delete();

        return back()->with('success', 'Aviso retirado.');
    }

    private function authorizeBusiness(Request $request, int $negocio): void
    {
        $owns = DB::table('sistem_negocios_usuarios')
            ->where('id_negocio', $negocio)
            ->where('id_usuario', $request->session()->get('id_usuario'))
            ->where('estatus', 'A')
            ->exists();

        abort_unless($owns, 404);
    }
}
