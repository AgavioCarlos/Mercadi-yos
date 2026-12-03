<?php

namespace App\Http\Controllers\Provider;

use App\Domain\Orders\Actions\GetPendingOrders;
use App\Domain\Orders\Actions\TransitionOrder as TransitionOrderAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $userId = (int) $request->session()->get('id_usuario');

        $orders = DB::table('pedido_pedidos as pedidos')
            ->join('sistem_negocios_usuarios as memberships', 'memberships.id_negocio', '=', 'pedidos.id_negocio')
            ->join('sistem_negocios as negocios', 'negocios.id_negocio', '=', 'pedidos.id_negocio')
            ->join('sistem_sucursales as sucursales', 'sucursales.id_sucursal', '=', 'pedidos.id_sucursal')
            ->join('auth_usuarios as usuarios', 'usuarios.id_usuario', '=', 'pedidos.id_usuario')
            ->join('sistem_personas as personas', 'personas.id_persona', '=', 'usuarios.id_persona')
            ->where('memberships.id_usuario', $userId)
            ->where('memberships.estatus', 'A')
            ->orderByDesc('pedidos.fecha_creacion')
            ->get([
                'pedidos.id_pedido as id',
                'negocios.nombre as negocio',
                'sucursales.nombre as sucursal',
                'pedidos.estatus_pedido as estatus',
                'pedidos.tipo_entrega',
                'pedidos.direccion_entrega',
                'pedidos.total',
                'pedidos.fecha_creacion as fecha',
                'personas.nombre as cliente_nombre',
                'personas.apellido_paterno as cliente_apellido',
                'personas.telefono',
            ]);

        $orderIds = $orders->pluck('id');
        $itemsByOrder = DB::table('pedido_pedidos_detalle as detalle')
            ->join('produc_productos as productos', 'productos.id_producto', '=', 'detalle.id_producto')
            ->whereIn('detalle.id_pedido', $orderIds)
            ->get(['detalle.id_pedido', 'productos.nombre', 'detalle.cantidad', 'detalle.precio_unitario', 'detalle.subtotal'])
            ->groupBy('id_pedido');
        $historyByOrder = DB::table('pedido_estatus_historial as historial')
            ->whereIn('historial.id_pedido', $orderIds)
            ->orderBy('historial.fecha_creacion')
            ->get([
                'historial.id_pedido',
                'historial.estatus_pedido as estatus',
                'historial.comentario',
                'historial.fecha_creacion as fecha',
            ])
            ->groupBy('id_pedido');

        return Inertia::render('provider/orders', [
            'orders' => $orders->map(fn ($order): array => [
                'id' => (int) $order->id,
                'negocio' => $order->negocio,
                'cliente' => trim($order->cliente_nombre.' '.($order->cliente_apellido ?? '')) ?: 'Cliente',
                'telefono' => $order->telefono,
                'sucursal' => $order->sucursal,
                'estatus' => $order->estatus,
                'tipo_entrega' => $order->tipo_entrega,
                'direccion_entrega' => $order->direccion_entrega,
                'total' => (float) $order->total,
                'fecha' => $order->fecha,
                'items' => ($itemsByOrder[$order->id] ?? collect())->map(fn ($item): array => [
                    'nombre' => $item->nombre,
                    'cantidad' => (int) $item->cantidad,
                    'precio_unitario' => (float) $item->precio_unitario,
                    'subtotal' => (float) $item->subtotal,
                ])->values()->all(),
                'historial' => ($historyByOrder[$order->id] ?? collect())->map(fn ($history): array => [
                    'estatus' => $history->estatus,
                    'comentario' => $history->comentario,
                    'fecha' => $history->fecha,
                ])->values()->all(),
            ])->values()->all(),
        ]);
    }

    public function pendingOrders(Request $request, GetPendingOrders $getPendingOrders): JsonResponse
    {
        $userId = (int) $request->session()->get('id_usuario');
        $pendingOrders = $getPendingOrders->execute($userId);

        return response()->json([
            'pendingOrders' => $pendingOrders,
            'ordersCount' => count($pendingOrders),
        ]);
    }

    public function confirmarPedido(Request $request, int $pedido, TransitionOrderAction $transitionOrder): RedirectResponse
    {
        $transitionOrder->execute(
            $pedido,
            (int) $request->session()->get('id_usuario'),
            'C',
            'Pedido confirmado por el negocio.',
        );

        return back()->with('success', 'Pedido confirmado.');
    }

    public function rechazarPedido(Request $request, int $pedido, TransitionOrderAction $transitionOrder): RedirectResponse
    {
        $transitionOrder->execute(
            $pedido,
            (int) $request->session()->get('id_usuario'),
            'X',
            'Pedido rechazado por el negocio.',
        );

        return back()->with('success', 'Pedido rechazado.');
    }

    public function updateStatus(Request $request, int $pedido, TransitionOrderAction $transitionOrder): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:C,P,T,E,X'],
            'comentario' => ['nullable', 'string', 'max:500'],
        ]);

        $status = $validated['status'];

        $defaultComments = [
            'C' => 'Pedido confirmado por el negocio.',
            'P' => 'El pedido está en preparación.',
            'T' => 'El pedido está listo / en camino.',
            'E' => 'Pedido entregado al cliente.',
            'X' => 'Pedido rechazado por el negocio.',
        ];

        $comment = $validated['comentario'] ?? $defaultComments[$status] ?? 'Actualización de estado.';

        $transitionOrder->execute(
            $pedido,
            (int) $request->session()->get('id_usuario'),
            $status,
            $comment,
        );

        $statusLabels = [
            'C' => 'confirmado',
            'P' => 'en preparación',
            'T' => 'marcado como listo',
            'E' => 'marcado como entregado',
            'X' => 'rechazado',
        ];

        return back()->with('success', "Pedido #{$pedido} {$statusLabels[$status]}.");
    }
}
