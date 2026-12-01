<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLojaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('loja'));
    }

    public function rules(): array
    {
        return [
            'nome' => ['sometimes', 'required', 'string', 'max:255'],
            'descricao' => ['sometimes', 'required', 'string', 'max:255'],
            'header' => ['sometimes', 'nullable', 'string', 'max:255'],
            'aberta' => ['sometimes', 'boolean'],
            'localizacao_id' => ['sometimes', 'nullable', 'integer', 'exists:localizacao,id'],
        ];
    }
}
