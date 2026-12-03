<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function misPedidos(Request $request): Response
    {
        $userId = $request->session()->get('id_usuario');

        $pedidos = DB::table('pedido_pedidos as pedidos')
            ->join('sistem_negocios as negocios', 'negocios.id_negocio', '=', 'pedidos.id_negocio')
            ->join('sistem_sucursales as sucursales', 'sucursales.id_sucursal', '=', 'pedidos.id_sucursal')
            ->where('pedidos.id_usuario', $userId)
            ->orderByDesc('pedidos.fecha_creacion')
            ->get([
                'pedidos.id_pedido as id',
                'negocios.nombre as negocio',
                'negocios.slug as negocio_slug',
                'sucursales.nombre as sucursal',
                'pedidos.estatus_pedido as estatus',
                'pedidos.tipo_entrega',
                'pedidos.direccion_entrega',
                'pedidos.total',
                'pedidos.fecha_creacion as fecha',
            ]);

        $itemsByPedido = DB::table('pedido_pedidos_detalle as detalle')
            ->join('produc_productos as productos', 'productos.id_producto', '=', 'detalle.id_producto')
            ->whereIn('detalle.id_pedido', $pedidos->pluck('id'))
            ->get(['detalle.id_pedido', 'productos.nombre', 'detalle.cantidad', 'detalle.precio_unitario', 'detalle.subtotal'])
            ->groupBy('id_pedido');

        return Inertia::render('client/orders', [
            'orders' => $pedidos->map(fn ($pedido): array => [
                'id' => $pedido->id,
                'negocio' => $pedido->negocio,
                'negocio_slug' => $pedido->negocio_slug,
                'sucursal' => $pedido->sucursal,
                'estatus' => $pedido->estatus,
                'tipo_entrega' => $pedido->tipo_entrega,
                'direccion_entrega' => $pedido->direccion_entrega,
                'total' => $pedido->total,
                'fecha' => $pedido->fecha,
                'items' => ($itemsByPedido[$pedido->id] ?? collect())->map(fn ($item): array => [
                    'nombre' => $item->nombre,
                    'cantidad' => $item->cantidad,
                    'precio_unitario' => $item->precio_unitario,
                    'subtotal' => $item->subtotal,
                ])->values(),
            ])->values(),
            'success' => session('success'),
            'pedido_id' => session('pedido_id'),
        ]);
    }
}
