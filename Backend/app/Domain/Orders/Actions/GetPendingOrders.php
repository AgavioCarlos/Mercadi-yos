<?php

namespace App\Domain\Orders\Actions;

use Illuminate\Support\Facades\DB;

class GetPendingOrders
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function execute(int $userId): array
    {
        $pedidos = DB::table('pedido_pedidos as pedidos')
            ->join('sistem_negocios_usuarios as memberships', 'memberships.id_negocio', '=', 'pedidos.id_negocio')
            ->join('sistem_sucursales as sucursales', 'sucursales.id_sucursal', '=', 'pedidos.id_sucursal')
            ->join('auth_usuarios as usuarios', 'usuarios.id_usuario', '=', 'pedidos.id_usuario')
            ->join('sistem_personas as personas', 'personas.id_persona', '=', 'usuarios.id_persona')
            ->where('memberships.id_usuario', $userId)
            ->where('memberships.estatus', 'A')
            ->where('pedidos.estatus_pedido', 'S')
            ->orderBy('pedidos.fecha_creacion')
            ->get([
                'pedidos.id_pedido as id',
                'pedidos.id_negocio as negocio_id',
                'pedidos.tipo_entrega',
                'pedidos.direccion_entrega',
                'pedidos.total',
                'pedidos.fecha_creacion as fecha',
                'sucursales.nombre as sucursal',
                'personas.nombre as cliente_nombre',
                'personas.apellido_paterno as cliente_apellido',
                'personas.telefono',
            ]);

        $itemsByPedido = DB::table('pedido_pedidos_detalle as detalle')
            ->join('produc_productos as productos', 'productos.id_producto', '=', 'detalle.id_producto')
            ->whereIn('detalle.id_pedido', $pedidos->pluck('id'))
            ->get(['detalle.id_pedido', 'productos.nombre', 'detalle.cantidad', 'detalle.precio_unitario', 'detalle.subtotal'])
            ->groupBy('id_pedido');

        return $pedidos->map(function ($pedido) use ($itemsByPedido): array {
            $items = ($itemsByPedido[$pedido->id] ?? collect())->map(fn ($item): array => [
                'nombre' => $item->nombre,
                'cantidad' => $item->cantidad,
                'precio_unitario' => (float) $item->precio_unitario,
                'subtotal' => (float) $item->subtotal,
            ])->values()->all();

            return [
                'id' => $pedido->id,
                'negocio_id' => $pedido->negocio_id,
                'cliente' => trim($pedido->cliente_nombre.' '.($pedido->cliente_apellido ?? '')),
                'telefono' => $pedido->telefono,
                'sucursal' => $pedido->sucursal,
                'tipo_entrega' => $pedido->tipo_entrega,
                'direccion_entrega' => $pedido->direccion_entrega,
                'items' => $items,
                'total' => (float) $pedido->total,
                'fecha' => $pedido->fecha,
            ];
        })->values()->all();
    }
}
