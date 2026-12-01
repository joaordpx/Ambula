<?php

namespace Database\Seeders;

use App\Models\Localizacao;
use Illuminate\Database\Seeder;

class LocalizacaoSeeder extends Seeder
{
    /**
     * Pontos do campus usados como local da loja e de entrega.
     */
    public const LOCAIS = [
        'Entrada do Prédio 3 - CCET',
        'Entrada do Prédio 2 - CCH',
        'Praça de Alimentação',
        'Biblioteca Central',
    ];

    public function run(): void
    {
        foreach (self::LOCAIS as $descricao) {
            Localizacao::firstOrCreate(['descricao' => $descricao]);
        }
    }
}
