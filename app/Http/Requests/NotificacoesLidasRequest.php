<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NotificacoesLidasRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => ['bail', 'required', 'uuid', 'distinct', Rule::exists('notificacoes', 'id')->where('usuario_id', $this->user()->getAuthIdentifier())],
        ];
    }
}
