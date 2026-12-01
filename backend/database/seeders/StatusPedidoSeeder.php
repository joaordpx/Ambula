<?php

namespace Database\Seeders;

use App\Models\StatusPedido;
use Illuminate\Database\Seeder;

class StatusPedidoSeeder extends Seeder
{
    /**
     * Etapas do pedido, na ordem em que acontecem (ids 1 a 5).
     */
    public const STATUS = ['Novo', 'Em preparo', 'Pronto', 'Entregue', 'Cancelado'];

    public function run(): void
    {
        foreach (self::STATUS as $descricao) {
            StatusPedido::firstOrCreate(['descricao' => $descricao]);
        }
    }
}
