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
            'bairro_id' => ['bail', 'nullable', Rule::prohibitedIf($this->anyFilled(['cep', 'latitude', 'longitude'])), 'integer', Rule::exists('bairros', 'id')->where(function ($query) {
                $query->where('ativo', true);
                if ($this->filled('cidade_id')) {
                    $query->where('cidade_id', $this->integer('cidade_id'));
                }
            })],
            'especialidade_id' => ['bail', 'nullable', 'integer', Rule::exists('especialidades', 'id')->where(function ($query) {
                if ($this->filled('categoria_id')) {
                    $query->where('categoria_id', $this->integer('categoria_id'));
                }
            })],
            'categoria_id' => 'bail|nullable|integer|exists:categorias_servicos,id',
            'cep' => ['bail', 'nullable', Rule::prohibitedIf($this->anyFilled(['latitude', 'longitude'])), 'string', 'regex:/^[0-9]{5}-?[0-9]{3}$/'],
            'latitude' => 'bail|nullable|required_with:longitude|numeric|between:-90,90',
            'longitude' => 'bail|nullable|required_with:latitude|numeric|between:-180,180',
            'page' => 'nullable|integer|min:1',
            'nota_min' => 'nullable|numeric|between:0,5',
            'ordem' => ['nullable', Rule::in(['relevancia', 'nota', 'avaliacoes', 'preco', 'distancia'])],
        ];
    }
}
