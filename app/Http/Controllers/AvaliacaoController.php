<?php

namespace App\Http\Controllers;

use App\Actions\Avaliacao\CriaAvaliacao;
use App\DTO\Avaliacao\NovaAvaliacaoDTO;
use App\Http\Requests\Avaliacao\StoreAvaliacaoRequest;
use App\Http\Resources\AvaliacaoResource;
use App\Models\Prestador\Prestador;
use Illuminate\Http\JsonResponse;

class AvaliacaoController extends Controller
{
    public function store(
        StoreAvaliacaoRequest $request,
        Prestador $prestador,
        CriaAvaliacao $action,
    ): JsonResponse {
        $avaliacao = $action->executa(new NovaAvaliacaoDTO(
            prestadorID: $prestador->id,
            usuarioID: (int) $request->user()->getAuthIdentifier(),
            nota: (int) $request->validated('nota'),
            comentario: $request->comentario(),
            midias: $request->midias(),
            solicitacaoID: $request->validated('solicitacao_id'),
        ));

        return $this->criado(AvaliacaoResource::make($avaliacao));
    }
}
