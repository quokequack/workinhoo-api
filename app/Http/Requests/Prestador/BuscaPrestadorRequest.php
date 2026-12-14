<?php

namespace App\Http\Requests\Prestador;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BuscaPrestadorRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'q' => 'nullable|string|max:120',
            'cidade_id' => 'bail|nullable|integer|exists:cidades,id',
            'bairro_id' => ['bail', 'nullable', 'integer', Rule::exists('bairros', 'id')->where(function ($query) {
                $query->where('ativo', true);
                if ($this->filled('cidade_id')) {
                    $query->where('cidade_id', $this->integer('cidade_id'));
                }
            })],
            'especialidade_id' => 'bail|nullable|integer|exists:especialidades,id',
            'page' => 'nullable|integer|min:1',
        ];
    }
}
