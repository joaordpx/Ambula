<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Avaliacao */
class AvaliacaoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pedido_id' => $this->pedido_id,
            'loja_id' => $this->loja_id,
            'nota' => $this->nota,
            'autor' => $this->whenLoaded('user', fn () => $this->user->name),
            'criado_em' => $this->created_at?->toIso8601String(),
        ];
    }
}
