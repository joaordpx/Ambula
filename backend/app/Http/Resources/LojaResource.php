<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Loja */
class LojaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'descricao' => $this->descricao,
            'header' => $this->header,
            'aberta' => $this->status,
            // o app compara com 'aberta'
            'status' => $this->status ? 'aberta' : 'fechada',
            'avaliacao' => round((float) $this->avaliacao, 1),
            'user_id' => $this->user_id,
            'localizacao' => new LocalizacaoResource($this->whenLoaded('localizacao')),
            'local_atuacao' => $this->whenLoaded('localizacao', fn () => $this->localizacao?->descricao),
            'produtos' => ProdutoResource::collection($this->whenLoaded('produtos')),
        ];
    }
}
