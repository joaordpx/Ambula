<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProdutoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('loja'));
    }

    public function rules(): array
    {
        return [
            'nome' => ['sometimes', 'required', 'string', 'max:255'],
            'valor' => ['sometimes', 'required', 'numeric', 'min:0', 'max:99999'],
            'descricao' => ['sometimes', 'nullable', 'string', 'max:255'],
            'imagem' => ['sometimes', 'nullable', 'string', 'max:255'],
            'categoria_produto_id' => ['sometimes', 'required', 'integer', 'exists:categoria_produto,id'],
        ];
    }
}
