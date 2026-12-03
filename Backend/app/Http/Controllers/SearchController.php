<?php

namespace App\Http\Controllers;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Búsqueda "¿Quién vende…?": productos publicados que coinciden con el texto,
 * sin distinguir mayúsculas ni acentos.
 */
class SearchController extends Controller
{
    private const ACCENTS_FROM = 'áéíóúüñÁÉÍÓÚÜÑ';

    private const ACCENTS_TO = 'aeiouunaeiouun';

    public function search(Request $request): JsonResponse
    {
        $term = $this->fold(trim((string) $request->query('q', '')));

        if (mb_strlen($term) < 2) {
            return response()->json(['productos' => [], 'negocios' => []]);
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';

        $products = DB::table('produc_productos as productos')
            ->join('sistem_negocios as negocios', 'negocios.id_negocio', '=', 'productos.id_negocio')
            ->join('produc_sucursal_productos as sp', 'sp.id_producto', '=', 'productos.id_producto')
            ->join('sistem_sucursales as sucursales', 'sucursales.id_sucursal', '=', 'sp.id_sucursal')
            ->where('productos.estatus', 'A')
            ->where('productos.oculto_por_plan', false)
            ->where('negocios.estatus', 'A')
            ->where('sucursales.estatus', 'A')
            ->where('sp.disponible', true)
            ->where(function (Builder $query) use ($like): void {
                $query->whereRaw($this->foldSql('productos.nombre').' LIKE ?', [$like])
                    ->orWhereRaw($this->foldSql("COALESCE(productos.descripcion, '')").' LIKE ?', [$like]);
            })
            ->groupBy('productos.id_producto', 'productos.nombre', 'negocios.id_negocio', 'negocios.nombre', 'negocios.slug', 'negocios.logo_url', 'productos.agotado_hasta')
            ->orderByRaw($this->foldSql('productos.nombre').' LIKE ? DESC', [$term.'%'])
            ->orderBy('productos.nombre')
            ->limit(24)
            ->get([
                'productos.id_producto as id',
                'productos.nombre',
                'negocios.id_negocio as negocio_id',
                'negocios.nombre as negocio',
                'negocios.slug',
                'negocios.logo_url',
                DB::raw('MIN(sp.precio) as precio'),
                DB::raw('CASE WHEN productos.agotado_hasta IS NOT NULL AND productos.agotado_hasta > CURRENT_TIMESTAMP THEN 1 ELSE 0 END as agotado'),
            ])
            ->map(function (object $product): object {
                $product->precio = $product->precio !== null ? (float) $product->precio : null;
                $product->agotado = (bool) $product->agotado;

                return $product;
            });

        return response()->json([
            'productos' => $products->values(),
            'negocios' => $products->pluck('negocio_id')->unique()->values(),
        ]);
    }

    /**
     * @param  literal-string  $column
     * @return literal-string
     */
    private function foldSql(string $column): string
    {
        return "TRANSLATE(LOWER({$column}), '".self::ACCENTS_FROM."', '".self::ACCENTS_TO."')";
    }

    private function fold(string $text): string
    {
        return strtr(mb_strtolower($text), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    }
}
