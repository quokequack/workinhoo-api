<?php

namespace App\Http\Requests\Prestador;

class TopPrestadoresRequest extends BuscaPrestadorRequest
{
    public function rules(): array
    {
        return array_replace(parent::rules(), [
            'latitude' => 'bail|required|numeric|between:-90,90',
            'longitude' => 'bail|required|numeric|between:-180,180',
            'cep' => 'prohibited',
            'bairro_id' => 'prohibited',
            'page' => 'prohibited',
        ]);
    }
}
