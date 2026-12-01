<?php

namespace App\Http\Requests;

use App\Models\StatusPedido;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateStatusPedidoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('updateStatus', [$this->route('pedido'), (string) $this->input('status')]);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(array_keys(StatusPedido::TRANSICOES))],
        ];
    }

    /**
     * O pedido só anda para as etapas permitidas em StatusPedido::TRANSICOES.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $atual = $this->route('pedido')->status;
                $novo = $this->input('status');

                if (! $atual->podeIrPara($novo)) {
                    $validator->errors()->add(
                        'status',
                        sprintf('Um pedido "%s" não pode ir para "%s".', $atual->descricao, $novo)
                    );
                }
            },
        ];
    }
}
