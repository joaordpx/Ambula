<?php

namespace App\Http\Controllers;

use App\Http\Resources\CategoriaResource;
use App\Http\Resources\LocalizacaoResource;
use App\Models\CategoriaProduto;
use App\Models\Localizacao;

/**
 * Tabelas de apoio usadas pelo app: categorias e locais do campus.
 */
class CatalogoController extends Controller
{
    public function categorias()
    {
        return CategoriaResource::collection(CategoriaProduto::orderBy('id')->get());
    }

    public function localizacoes()
    {
        return LocalizacaoResource::collection(Localizacao::orderBy('id')->get());
    }
}
