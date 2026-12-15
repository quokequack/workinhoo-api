<?php

namespace App\Http\Controllers\Orcamento;

use App\Actions\Orcamento\ListaMinhasSolicitacoes;
use App\Http\Requests\Orcamento\ListaMinhasSolicitacoesRequest;
use App\Http\Resources\Orcamento\SolicitacaoOrcamentoResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListaMinhasSolicitacoesController
{
    public function __invoke(ListaMinhasSolicitacoesRequest $request, ListaMinhasSolicitacoes $lista): AnonymousResourceCollection
    {
        return SolicitacaoOrcamentoResource::collection($lista->executa($request->user(), $request->validated()));
    }
}
