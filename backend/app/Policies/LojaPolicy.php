<?php

namespace App\Policies;

use App\Models\Loja;
use App\Models\User;

class LojaPolicy
{
    /**
     * Cada usuário pode ter uma loja só.
     */
    public function create(User $user): bool
    {
        return ! $user->loja()->exists();
    }

    /**
     * Editar dados, cardápio, estoque e ver os pedidos: só o dono.
     */
    public function update(User $user, Loja $loja): bool
    {
        return $loja->user_id === $user->id;
    }
}
