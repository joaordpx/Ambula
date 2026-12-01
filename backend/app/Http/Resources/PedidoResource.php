<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Pedido */
class PedidoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $itens = $this->itens->map(fn ($item) => [
            'produto_id' => $item->produto_id,
            'nome_produto' => $item->produto?->nome,
            'quantidade' => $item->quantidade,
            'valor_unitario' => $item->valor_unitario,
            'subtotal' => round($item->valor_unitario * $item->quantidade, 2),
        ]);

        return [
            'id' => $this->id,
            'status' => $this->status->slug,
            'status_descricao' => $this->status->descricao,
            'pagamento' => $this->pagamento,
            'total' => round($itens->sum('subtotal'), 2),
            'criado_em' => $this->created_at?->toIso8601String(),
            'loja' => [
                'id' => $this->loja->id,
                'nome' => $this->loja->nome,
                'header' => $this->loja->header,
            ],
            'cliente' => [
                'id' => $this->user->id,
                'nome' => $this->user->name,
                'telefone' => $this->user->telefone,
            ],
            'local_entrega' => new LocalizacaoResource($this->whenLoaded('localEntrega')),
            'itens' => $itens,
            'avaliacao' => $this->avaliacao?->nota,
        ];
    }
}
