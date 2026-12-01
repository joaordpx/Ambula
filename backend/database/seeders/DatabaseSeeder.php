<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Tabelas de apoio e, em seguida, os dados de demonstração.
     */
    public function run(): void
    {
        $this->call([
            StatusPedidoSeeder::class,
            CategoriaProdutoSeeder::class,
            LocalizacaoSeeder::class,
            DemoSeeder::class,
        ]);
    }
}
