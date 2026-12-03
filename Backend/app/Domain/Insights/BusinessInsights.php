<?php

namespace App\Domain\Insights;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Estadísticas de la ficha del negocio, agregadas por día y sin datos
 * personales del visitante: solo cuántas veces se vio la ficha y cuántas se
 * usaron sus botones de contacto.
 */
class BusinessInsights
{
    public const TYPES = ['vista', 'whatsapp', 'llamada', 'mapa', 'compartir', 'lista'];

    private const BOT_PATTERN = '/bot|crawl|spider|slurp|facebookexternalhit|whatsapp|preview|curl|wget|headless/i';

    public function record(int $businessId, string $type, ?Request $request = null): void
    {
        if (! in_array($type, self::TYPES, true)) {
            return;
        }

        if ($request !== null && $this->shouldIgnore($businessId, $request)) {
            return;
        }

        $date = now(config('modulos.zona_horaria'))->toDateString();

        DB::statement(
            'INSERT INTO negocio_estadisticas_diarias (id_negocio, fecha, tipo, total) VALUES (?, ?, ?, 1)
             ON CONFLICT (id_negocio, fecha, tipo) DO UPDATE SET total = negocio_estadisticas_diarias.total + 1',
            [$businessId, $date, $type],
        );
    }

    /** Registra la vista una vez por sesión, negocio y día. */
    public function recordView(int $businessId, Request $request): void
    {
        $key = 'vistas.'.now(config('modulos.zona_horaria'))->toDateString().'.'.$businessId;

        if ($request->session()->has($key)) {
            return;
        }

        $request->session()->put($key, true);
        $this->record($businessId, 'vista', $request);
    }

    /**
     * Totales por tipo en los últimos 7 y 30 días y serie diaria de 30 días.
     *
     * @param  array<int, int>  $businessIds
     * @return array<int, array{d7: array<string, int>, d30: array<string, int>, diario: list<array{fecha: string, vistas: int, contactos: int}>}>
     */
    public function summary(array $businessIds): array
    {
        $today = now(config('modulos.zona_horaria'))->startOfDay();
        $from30 = $today->subDays(29)->toDateString();
        $from7 = $today->subDays(6)->toDateString();

        $rows = DB::table('negocio_estadisticas_diarias')
            ->whereIn('id_negocio', $businessIds)
            ->where('fecha', '>=', $from30)
            ->get(['id_negocio', 'fecha', 'tipo', 'total']);

        $dates = [];

        for ($i = 29; $i >= 0; $i--) {
            $dates[] = $today->subDays($i)->toDateString();
        }

        $empty = array_fill_keys(self::TYPES, 0);
        /** @var array<int, array<string, int>> $last7 */
        $last7 = [];
        /** @var array<int, array<string, int>> $last30 */
        $last30 = [];
        $daily = array_fill_keys($businessIds, array_fill_keys($dates, ['vistas' => 0, 'contactos' => 0]));

        foreach ($rows as $row) {
            $businessId = (int) $row->id_negocio;
            $date = substr((string) $row->fecha, 0, 10);
            $type = (string) $row->tipo;
            $total = (int) $row->total;

            if (! isset($daily[$businessId]) || ! in_array($type, self::TYPES, true)) {
                continue;
            }

            $last30[$businessId][$type] = ($last30[$businessId][$type] ?? 0) + $total;

            if ($date >= $from7) {
                $last7[$businessId][$type] = ($last7[$businessId][$type] ?? 0) + $total;
            }

            if (isset($daily[$businessId][$date])) {
                $daily[$businessId][$date][$type === 'vista' ? 'vistas' : 'contactos'] += $total;
            }
        }

        $result = [];

        foreach ($businessIds as $businessId) {
            $series = [];

            foreach ($daily[$businessId] as $date => $values) {
                $series[] = ['fecha' => (string) $date, 'vistas' => $values['vistas'], 'contactos' => $values['contactos']];
            }

            $result[$businessId] = [
                'd7' => array_merge($empty, $last7[$businessId] ?? []),
                'd30' => array_merge($empty, $last30[$businessId] ?? []),
                'diario' => $series,
            ];
        }

        return $result;
    }

    private function shouldIgnore(int $businessId, Request $request): bool
    {
        if (preg_match(self::BOT_PATTERN, (string) $request->userAgent())) {
            return true;
        }

        $userId = $request->session()->get('id_usuario');

        // No contar las visitas del propio negocio.
        return $userId !== null && DB::table('sistem_negocios_usuarios')
            ->where('id_negocio', $businessId)
            ->where('id_usuario', $userId)
            ->where('estatus', 'A')
            ->exists();
    }
}
