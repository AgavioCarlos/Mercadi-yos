<?php

namespace App\Domain\Orders\Actions;

use Illuminate\Support\Facades\DB;

class CreateOrder
{
    /**
     * @param  array<int, array{id_producto: int, nombre: string, cantidad: int, precio_unitario: float, subtotal: float}>  $lines
     */
    public function execute(
        int $businessId,
        int $branchId,
        int $userId,
        string $deliveryType,
        ?string $address,
        float $total,
        array $lines,
    ): int {
        return DB::transaction(function () use ($businessId, $branchId, $userId, $deliveryType, $address, $total, $lines): int {
            $orderId = DB::table('pedido_pedidos')->insertGetId([
                'id_negocio' => $businessId,
                'id_sucursal' => $branchId,
                'id_usuario' => $userId,
                'estatus_pedido' => 'S',
                'subtotal' => $total,
                'costo_envio' => 0,
                'descuento' => 0,
                'total' => $total,
                'tipo_entrega' => $deliveryType,
                'direccion_entrega' => $address,
                'fecha_creacion' => now(),
            ], 'id_pedido');

            foreach ($lines as $line) {
                DB::table('pedido_pedidos_detalle')->insert([
                    'id_pedido' => $orderId,
                    'id_producto' => $line['id_producto'],
                    'cantidad' => $line['cantidad'],
                    'precio_unitario' => $line['precio_unitario'],
                    'subtotal' => $line['subtotal'],
                ]);
            }

            DB::table('pedido_estatus_historial')->insert([
                'id_pedido' => $orderId,
                'estatus_pedido' => 'S',
                'comentario' => 'Pedido solicitado por el cliente.',
                'id_usuario_cambio' => $userId,
                'fecha_creacion' => now(),
            ]);

            return $orderId;
        });
    }
}
