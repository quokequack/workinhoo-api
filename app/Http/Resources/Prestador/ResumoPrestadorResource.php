<?php

namespace App\Http\Resources\Prestador;

use App\Models\Prestador\Prestador;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Prestador */
class ResumoPrestadorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'nome' => $this->usuario->nome,
            'foto_url' => route('prestadores.foto', $this->id),
            'especialidades' => $this->especialidades->map(fn ($especialidade) => [
                'id' => $especialidade->id,
                'nome' => $especialidade->nome,
            ]),
            'cidade' => ['id' => $this->cidade->id, 'nome' => $this->cidade->nome, 'uf' => $this->cidade->estado->uf],
            'bairros' => $this->bairros->where('ativo', true)->map(fn ($bairro) => ['id' => $bairro->id, 'nome' => $bairro->nome])->values(),
            'atende_cidade_toda' => $this->atende_cidade_toda,
            'nota_media' => (float) ($this->avaliacoes_avg_nota ?? 0),
            'qtd_avaliacoes' => (int) $this->avaliacoes_count,
            'distancia_km' => $this->whenHas('distancia_km', fn ($valor) => $valor === null ? null : (float) $valor),
            'preco_base' => $this->whenHas('preco_base_minimo', fn ($valor) => $valor === null ? null : (float) $valor),
            'qtd_servicos_concluidos' => $this->whenHas('qtd_servicos_concluidos', fn ($quantidade) => (int) $quantidade),
        ];
    }
}
