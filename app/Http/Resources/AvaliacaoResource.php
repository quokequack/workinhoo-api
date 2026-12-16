<?php

namespace App\Http\Resources;

use App\Models\Avaliacao\Avaliacao;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Avaliacao */
class AvaliacaoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nota' => $this->nota,
            'comentario' => $this->comentario,
            'midias' => $this->midias->map(fn ($midia) => [
                'id' => $midia->id,
                'midia_url' => route('avaliacoes.midias', [$this->id, $midia->id]),
            ]),
        ];
    }
}
