<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAvaliacaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('avaliar', $this->route('pedido'));
    }

    public function rules(): array
    {
        return [
            'nota' => ['required', 'integer', 'between:1,5'],
        ];
    }
}
