<?php

namespace App\Http\Resources\Prestador;

use App\Models\Prestador\CategoriaServico;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CategoriaServico */
class CategoriaServicoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'slug' => $this->slug,
            'qtd_especialidades' => (int) $this->especialidades_count,
            'qtd_prestadores' => (int) $this->resource->getAttribute('qtd_prestadores'),
            'especialidades' => ListaEspecialidadeResource::collection($this->especialidades),
        ];
    }
}
