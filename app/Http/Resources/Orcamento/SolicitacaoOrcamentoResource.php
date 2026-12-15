<?php

namespace App\Http\Resources\Orcamento;

use App\Enums\Orcamento\StatusSolicitacao;
use App\Models\Orcamento\PrestadorOrcamento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PrestadorOrcamento */
class SolicitacaoOrcamentoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $status = StatusSolicitacao::daSolicitacao($this->resource);
        $acordo = null;
        if ($this->acordo) {
            $acordo = ['id' => $this->acordo->id, 'finalizado' => $this->acordo->finalizado];
        }

        return [
            'id' => $this->id,
            'descricao' => $this->descricao,
            'valor' => $this->valor,
            'observacao_prestador' => $this->observacao_prestador,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'status' => $status->value,
            'status_rotulo' => $status->rotulo(),
            'prestador' => [
                'id' => $this->prestador->id,
                'uuid' => $this->prestador->uuid,
                'nome' => $this->prestador->usuario->nome,
                'foto_url' => route('prestadores.foto', $this->prestador->id),
            ],
            'especialidade' => [
                'id' => $this->especialidadePrestador->id,
                'nome' => $this->especialidadePrestador->nome,
            ],
            'acordo' => $acordo,
        ];
    }
}
