<?php

namespace App\Http\Controllers;

use App\Domain\Insights\BusinessInsights;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InteractionController extends Controller
{
    public function store(Request $request, string $slug, BusinessInsights $insights): JsonResponse
    {
        $validated = $request->validate([
            'tipo' => ['required', 'string', Rule::in(array_diff(BusinessInsights::TYPES, ['vista']))],
        ]);

        $businessId = DB::table('sistem_negocios')
            ->where('slug', $slug)
            ->where('estatus', 'A')
            ->value('id_negocio');

        abort_unless($businessId !== null, 404);

        $insights->record((int) $businessId, $validated['tipo'], $request);

        return response()->json(['ok' => true]);
    }
}
