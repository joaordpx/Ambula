<?php

namespace Database\Seeders;

use App\Models\Localizacao;
use Illuminate\Database\Seeder;

class LocalizacaoSeeder extends Seeder
{
    /**
     * Pontos do campus usados como local da loja e de entrega:
     * [descrição, referência, latitude, longitude].
     */
    public const LOCAIS = [
        ['Entrada do Prédio 3 - CCET', 'Entrada principal do CCET, próxima ao estacionamento.', -16.7280000, -43.8610000],
        ['Entrada do Prédio 2 - CCH', 'Ao lado da cantina do CCH.', -16.7275000, -43.8605000],
        ['Praça de Alimentação', 'Ponto central da universidade, próximo aos quiosques.', -16.7278000, -43.8613000],
        ['Biblioteca Central', 'Hall de entrada da biblioteca.', -16.7283000, -43.8602000],
    ];

    public function run(): void
    {
        foreach (self::LOCAIS as [$descricao, $referencia, $latitude, $longitude]) {
            Localizacao::updateOrCreate(
                ['descricao' => $descricao],
                ['referencia' => $referencia, 'latitude' => $latitude, 'longitude' => $longitude],
            );
        }
    }
}
