<?php

namespace App\Policies;

use App\Models\Pedido;
use App\Models\StatusPedido;
use App\Models\User;

class PedidoPolicy
{
    /**
     * Comprador que fez o pedido ou dono da loja.
     */
    public function view(User $user, Pedido $pedido): bool
    {
        return $pedido->user_id === $user->id || $this->ehDonoDaLoja($user, $pedido);
    }

    /**
     * O vendedor move o pedido entre as etapas. O comprador só pode
     * cancelar enquanto o pedido ainda é novo.
     */
    public function updateStatus(User $user, Pedido $pedido, string $novoStatus): bool
    {
        if ($this->ehDonoDaLoja($user, $pedido)) {
            return true;
        }

        return $pedido->user_id === $user->id
            && $novoStatus === StatusPedido::CANCELADO
            && $pedido->status->slug === StatusPedido::NOVO;
    }

    /**
     * Só quem comprou, depois da entrega, e uma vez.
     */
    public function avaliar(User $user, Pedido $pedido): bool
    {
        return $pedido->user_id === $user->id
            && $pedido->status->slug === StatusPedido::ENTREGUE
            && ! $pedido->avaliacao()->exists();
    }

    private function ehDonoDaLoja(User $user, Pedido $pedido): bool
    {
        return $pedido->loja->user_id === $user->id;
    }
}
