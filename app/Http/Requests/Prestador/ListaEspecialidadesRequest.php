<?php

namespace App\Http\Requests\Prestador;

use Illuminate\Foundation\Http\FormRequest;

class ListaEspecialidadesRequest extends FormRequest
{
    public function rules(): array
    {
        return ['categoria_id' => 'bail|nullable|integer|exists:categorias_servicos,id'];
    }
}
