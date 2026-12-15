<?php

namespace App\Http\Requests\Orcamento;

use App\Enums\Orcamento\StatusSolicitacao;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListaMinhasSolicitacoesRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(StatusSolicitacao::class)],
            'page' => 'nullable|integer|min:1',
            'usuario_id' => 'prohibited',
            'solicitante_id' => 'prohibited',
            'idUsuario' => 'prohibited',
        ];
    }
}
