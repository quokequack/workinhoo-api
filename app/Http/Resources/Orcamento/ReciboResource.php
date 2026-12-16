<?php

namespace App\Http\Resources\Orcamento;

use App\Models\Orcamento\Recibo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Recibo */
class ReciboResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'numero' => 'REC-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT),
            'emitidoEm' => $this->created_at?->toISOString(),
            'solicitacao' => new SolicitacaoCompletaResource($this->acordo->orcamento),
            'acordo_id' => $this->acordo_id,
            'data_servico' => $this->data_servico,
        ];
    }
}
