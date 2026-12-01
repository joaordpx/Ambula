<?php

namespace Database\Seeders;

use App\Models\CategoriaProduto;
use Illuminate\Database\Seeder;

class CategoriaProdutoSeeder extends Seeder
{
    /**
     * Mesmas categorias exibidas na home do app.
     */
    public const CATEGORIAS = ['Bebidas', 'Salgados', 'Sobremesas', 'Promoções', 'Lanches', 'Café'];

    public function run(): void
    {
        foreach (self::CATEGORIAS as $descricao) {
            CategoriaProduto::firstOrCreate(['descricao' => $descricao]);
        }
    }
}
