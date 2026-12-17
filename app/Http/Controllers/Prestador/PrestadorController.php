<?php

namespace App\Http\Controllers\Prestador;

use App\Actions\Prestador\BuscaPrestadores;
use App\Http\Requests\Prestador\BuscaPrestadorRequest;
use App\Http\Requests\Prestador\DestaquesPrestadoresRequest;
use App\Http\Requests\Prestador\TopPrestadoresRequest;
use App\Http\Resources\Prestador\PerfilPrestadorResource;
use App\Http\Resources\Prestador\ResumoPrestadorResource;
use App\Models\Prestador\Prestador;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PrestadorController
{
    public function index(BuscaPrestadorRequest $request, BuscaPrestadores $busca): AnonymousResourceCollection
    {
        return ResumoPrestadorResource::collection($busca->executa($request->validated(), $request->user('sanctum')?->id));
    }

    public function top10(TopPrestadoresRequest $request, BuscaPrestadores $busca): AnonymousResourceCollection
    {
        return ResumoPrestadorResource::collection($busca->top10($request->validated(), $request->user('sanctum')?->id));
    }

    public function destaques(DestaquesPrestadoresRequest $request, BuscaPrestadores $busca): AnonymousResourceCollection
    {
        return ResumoPrestadorResource::collection($busca->buscaDestaques($request->validated(), $request->user('sanctum')?->id));
    }

    public function show(Prestador $prestador): PerfilPrestadorResource
    {
        abort_if($prestador->usuario->excluido_em !== null, 404);
        $prestador->load(['usuario', 'cidade.estado', 'bairros', 'especialidades', 'portfolios', 'avaliacoes' => fn ($query) => $query->latest('id'), 'avaliacoes.usuario'])
            ->loadAvg('avaliacoes', 'nota')->loadCount('avaliacoes')->loadCount(['solicitacoesOrcamento as qtd_servicos_concluidos' => fn ($query) => $query->whereHas('acordo', fn ($acordo) => $acordo->where('finalizado', true))]);

        return PerfilPrestadorResource::make($prestador);
    }
}
