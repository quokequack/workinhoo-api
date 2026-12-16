<?php

namespace App\Http\Resources;

use App\Models\Notificacao;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Notificacao */
class NotificacaoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tipo' => $this->tipo,
            'titulo' => $this->titulo,
            'texto' => $this->texto,
            'criadaEm' => $this->created_at->toISOString(),
            'solicitacaoId' => $this->solicitacao_id,
            'lida' => $this->lida_em !== null,
        ];
    }
}
