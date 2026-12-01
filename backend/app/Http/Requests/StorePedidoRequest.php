<?php

namespace App\Http\Requests;

use App\Models\Estoque;
use App\Models\Loja;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePedidoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'loja_id' => ['required', 'integer', 'exists:loja,id'],
            'localizacao_id' => ['nullable', 'integer', 'exists:localizacao,id'],
            'pagamento' => ['sometimes', 'boolean'],
            'itens' => ['required', 'array', 'min:1'],
            'itens.*.produto_id' => ['required', 'integer', 'distinct'],
            'itens.*.quantidade' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * Regras que dependem do banco: loja aberta, produto no cardápio
     * da loja e estoque suficiente.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $loja = Loja::find($this->integer('loja_id'));

                if (! $loja->status) {
                    $validator->errors()->add('loja_id', 'A loja está fechada no momento.');

                    return;
                }

                $estoques = Estoque::where('loja_id', $loja->id)
                    ->whereIn('produto_id', collect($this->input('itens'))->pluck('produto_id'))
                    ->get()
                    ->keyBy('produto_id');

                foreach ($this->input('itens') as $i => $item) {
                    $estoque = $estoques->get($item['produto_id']);

                    if (! $estoque) {
                        $validator->errors()->add("itens.$i.produto_id", 'Produto não pertence a esta loja.');
                    } elseif ($estoque->quantidade < $item['quantidade']) {
                        $validator->errors()->add(
                            "itens.$i.quantidade",
                            "Estoque insuficiente: restam {$estoque->quantidade} unidade(s)."
                        );
                    }
                }
            },
        ];
    }
}
