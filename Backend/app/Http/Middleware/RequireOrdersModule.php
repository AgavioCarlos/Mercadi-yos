<?php

namespace App\Http\Middleware;

use App\Domain\Plans\BusinessPlan;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bloquea las rutas de pedidos mientras el módulo esté apagado.
 *
 * Con `provider` exige además que alguno de los negocios del proveedor
 * tenga el módulo PEDIDOS vigente. La validación por negocio al crear un
 * pedido se hace en el controlador.
 */
class RequireOrdersModule
{
    public function __construct(private readonly BusinessPlan $plan) {}

    public function handle(Request $request, Closure $next, ?string $scope = null): Response
    {
        $enabled = $scope === 'provider'
            ? $this->plan->ordersEnabledForMember((int) $request->session()->get('id_usuario'))
            : $this->plan->ordersGloballyEnabled();

        if ($enabled) {
            return $next($request);
        }

        $message = 'Los pedidos en línea aún no están disponibles. Puedes contactar al negocio por WhatsApp.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        $fallback = $scope === 'provider' ? route('dashboard') : route('home');

        return $request->isMethod('GET')
            ? redirect($fallback)->with('error', $message)
            : back(fallback: $fallback)->with('error', $message);
    }
}
