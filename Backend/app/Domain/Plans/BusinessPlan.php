<?php

namespace App\Domain\Plans;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Resuelve qué módulos y límites aplican a un negocio.
 *
 * Plan gratuito: catálogo básico (config `modulos.gratis`).
 * Módulos de pago en `negocio_modulos`: CATALOGO (catálogo completo) y
 * PEDIDOS, que incluye CATALOGO vía `catalo_modulos.incluye_modulo`.
 */
class BusinessPlan
{
    public const CATALOGO = 'CATALOGO';

    public const PEDIDOS = 'PEDIDOS';

    /** @var array<int, list<string>> */
    private array $cache = [];

    /**
     * Claves de módulos vigentes para el negocio (incluye los contenidos).
     *
     * @return list<string>
     */
    public function activeModules(int $businessId): array
    {
        if (isset($this->cache[$businessId])) {
            return $this->cache[$businessId];
        }

        if (! Schema::hasTable('negocio_modulos')) {
            return $this->cache[$businessId] = [];
        }

        $graceLimit = now()->subDays((int) config('modulos.dias_gracia', 7));

        $rows = DB::table('negocio_modulos as nm')
            ->join('catalo_modulos as m', 'm.id_modulo', '=', 'nm.id_modulo')
            ->where('nm.id_negocio', $businessId)
            ->where('nm.estatus', 'A')
            ->where('m.estatus', 'A')
            ->where('nm.fecha_inicio', '<=', now())
            ->where(fn ($query) => $query->whereNull('nm.fecha_fin')->orWhere('nm.fecha_fin', '>', $graceLimit))
            ->get(['m.clave', 'm.incluye_modulo']);

        $modules = [];

        foreach ($rows as $row) {
            $modules[] = $row->clave;

            if ($row->incluye_modulo) {
                $modules[] = $row->incluye_modulo;
            }
        }

        return $this->cache[$businessId] = array_values(array_unique($modules));
    }

    public function has(int $businessId, string $module): bool
    {
        return in_array($module, $this->activeModules($businessId), true);
    }

    /**
     * @return array{plan: string, max_productos: int, max_imagenes_producto: int, max_ofertas_activas: int|null}
     */
    public function limits(int $businessId): array
    {
        $free = config('modulos.gratis');

        if (! $this->has($businessId, self::CATALOGO)) {
            return [
                'plan' => 'gratis',
                'max_productos' => (int) $free['max_productos'],
                'max_imagenes_producto' => (int) $free['max_imagenes_producto'],
                'max_ofertas_activas' => (int) $free['max_ofertas_activas'],
            ];
        }

        $module = DB::table('catalo_modulos')->where('clave', self::CATALOGO)->first();

        return [
            'plan' => $this->has($businessId, self::PEDIDOS) ? 'pedidos' : 'catalogo',
            'max_productos' => (int) ($module->max_productos ?? 100),
            'max_imagenes_producto' => (int) ($module->max_imagenes_producto ?? 5),
            'max_ofertas_activas' => null,
        ];
    }

    public function ordersGloballyEnabled(): bool
    {
        return (bool) config('modulos.pedidos.habilitado', false);
    }

    /** El negocio puede recibir pedidos por la plataforma. */
    public function ordersEnabled(int $businessId): bool
    {
        return $this->ordersGloballyEnabled() && $this->has($businessId, self::PEDIDOS);
    }

    /** Alguno de los negocios del usuario (proveedor) recibe pedidos. */
    public function ordersEnabledForMember(int $userId): bool
    {
        if (! $this->ordersGloballyEnabled()) {
            return false;
        }

        return DB::table('sistem_negocios_usuarios')
            ->where('id_usuario', $userId)
            ->where('estatus', 'A')
            ->pluck('id_negocio')
            ->contains(fn ($businessId): bool => $this->ordersEnabled((int) $businessId));
    }
}
