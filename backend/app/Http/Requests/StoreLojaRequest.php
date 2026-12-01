<?php

namespace App\Http\Requests;

use App\Models\Loja;
use Illuminate\Foundation\Http\FormRequest;

class StoreLojaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Loja::class);
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255'],
            'descricao' => ['required', 'string', 'max:255'],
            'header' => ['nullable', 'string', 'max:255'],
            'aberta' => ['sometimes', 'boolean'],
            'localizacao_id' => ['nullable', 'integer', 'exists:localizacao,id'],
        ];
    }
}
