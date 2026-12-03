<?php

namespace App\Domain\Orders\Actions;

use Illuminate\Support\Facades\DB;

class TransitionOrder
{
    public function execute(int $orderId, int $userId, string $status, string $comment): void
    {
        DB::transaction(function () use ($orderId, $userId, $status, $comment): void {
            $order = DB::table('pedido_pedidos as pedidos')
                ->join('sistem_negocios_usuarios as memberships', 'memberships.id_negocio', '=', 'pedidos.id_negocio')
                ->where('pedidos.id_pedido', $orderId)
                ->where('memberships.id_usuario', $userId)
                ->where('memberships.estatus', 'A')
                ->lockForUpdate()
                ->first(['pedidos.id_pedido', 'pedidos.estatus_pedido']);

            abort_unless($order !== null, 404);

            $allowedTransitions = [
                'S' => ['C', 'X'],
                'C' => ['P', 'X'],
                'P' => ['T', 'E'],
                'T' => ['E'],
            ];

            $currentStatus = $order->estatus_pedido;
            abort_unless(
                isset($allowedTransitions[$currentStatus]) && in_array($status, $allowedTransitions[$currentStatus], true),
                409,
                "No se puede cambiar el estado del pedido de {$currentStatus} a {$status}."
            );

            DB::table('pedido_pedidos')->where('id_pedido', $orderId)->update([
                'estatus_pedido' => $status,
                'fecha_actualizacion' => now(),
            ]);

            DB::table('pedido_estatus_historial')->insert([
                'id_pedido' => $orderId,
                'estatus_pedido' => $status,
                'comentario' => $comment,
                'id_usuario_cambio' => $userId,
                'fecha_creacion' => now(),
            ]);
        });
    }
}
