<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProdutoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('loja'));
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255'],
            'valor' => ['required', 'numeric', 'min:0', 'max:99999'],
            'descricao' => ['nullable', 'string', 'max:255'],
            'imagem' => ['nullable', 'string', 'max:255'],
            'categoria_produto_id' => ['required', 'integer', 'exists:categoria_produto,id'],
            'quantidade' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
