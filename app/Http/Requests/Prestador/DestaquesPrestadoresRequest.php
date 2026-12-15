<?php

namespace App\Http\Requests\Prestador;

class DestaquesPrestadoresRequest extends BuscaPrestadorRequest
{
    public function rules(): array
    {
        return array_replace(parent::rules(), ['page' => 'prohibited']);
    }
}
