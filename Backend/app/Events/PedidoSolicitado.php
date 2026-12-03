<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class PedidoSolicitado implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    /**
     * @param  array<string, mixed>  $pedido
     */
    public function __construct(
        public int $negocioId,
        public array $pedido,
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('negocio.'.$this->negocioId.'.pedidos')];
    }

    public function broadcastAs(): string
    {
        return 'pedido.solicitado';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return $this->pedido;
    }
}
