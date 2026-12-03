<?php

namespace App\Domain\Businesses;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Aviso del día vigente de cada negocio. */
class BusinessNotices
{
    /**
     * @param  iterable<int>  $businessIds
     * @return Collection<array-key, \stdClass>
     */
    public function current(iterable $businessIds): Collection
    {
        $ids = collect($businessIds)->filter()->unique()->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        return DB::table('negocio_avisos')
            ->whereIn('id_negocio', $ids)
            ->where('vence_en', '>', now())
            ->get(['id_negocio', 'texto', 'tipo', 'vence_en'])
            ->keyBy('id_negocio');
    }
}
