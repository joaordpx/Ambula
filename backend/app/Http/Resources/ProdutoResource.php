<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Produto sempre visto dentro de uma loja: vem pelo cardápio da loja
 * (pivot de estoque) ou com a relação "estoques.loja" carregada.
 *
 * @mixin \App\Models\Produto
 */
class ProdutoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $estoque = $this->pivot
            ?? ($this->relationLoaded('estoques') ? $this->estoques->first() : null);

        $loja = $estoque && $estoque->relationLoaded('loja') ? $estoque->loja : null;

        return [
            'id' => $this->id,
            'loja_id' => $estoque?->loja_id,
            'nome' => $this->nome,
            'descricao' => $this->descricao,
            'valor' => $this->valor,
            'preco' => $this->valor,
            'imagem' => $this->imagem,
            'categoria_id' => $this->categoria_produto_id,
            'categoria' => $this->whenLoaded('categoria', fn () => $this->categoria?->descricao),
            'quantidade_estoque' => $estoque?->quantidade,
            'vendidos' => $this->whenHas('vendidos', fn ($v) => (int) $v),
            'loja' => $this->when($loja !== null, fn () => [
                'id' => $loja->id,
                'nome' => $loja->nome,
                'avaliacao' => round((float) $loja->avaliacao, 1),
                'aberta' => $loja->status,
                'header' => $loja->header,
            ]),
        ];
    }
}
