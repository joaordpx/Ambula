<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAvaliacaoRequest;
use App\Http\Resources\AvaliacaoResource;
use App\Models\Loja;
use App\Models\Pedido;

class AvaliacaoController extends Controller
{
    /**
     * GET /lojas/{loja}/avaliacoes
     */
    public function porLoja(Loja $loja)
    {
        return AvaliacaoResource::collection(
            $loja->avaliacoes()->with('user')->latest()->get()
        );
    }

    /**
     * POST /pedidos/{pedido}/avaliacao
     * A nota média da loja é recalculada pelo trigger trg_avaliacao_after_insert.
     */
    public function store(StoreAvaliacaoRequest $request, Pedido $pedido)
    {
        $avaliacao = $pedido->avaliacao()->create([
            'user_id' => $request->user()->id,
            'loja_id' => $pedido->loja_id,
            'nota' => $request->integer('nota'),
        ]);

        return (new AvaliacaoResource($avaliacao->load('user')))
            ->response()
            ->setStatusCode(201);
    }
}
