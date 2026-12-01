<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEstoqueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('loja'));
    }

    public function rules(): array
    {
        return [
            'quantidade' => ['required', 'integer', 'min:0'],
        ];
    }
}
