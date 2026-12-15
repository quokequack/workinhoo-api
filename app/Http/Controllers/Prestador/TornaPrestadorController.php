<?php

namespace App\Http\Controllers\Prestador;

use App\Actions\Prestador\TornaPrestador;
use App\DTO\Prestador\NovoPrestadorDTO;
use App\Http\Requests\Prestador\TornaPrestadorRequest;
use App\Http\Resources\Prestador\ResumoPrestadorResource;
use App\Models\Usuario\Usuario;
use Illuminate\Http\JsonResponse;

class TornaPrestadorController
{
    public function __invoke(TornaPrestadorRequest $request, TornaPrestador $tornaPrestador): JsonResponse
    {
        /** @var Usuario $usuario */
        $usuario = $request->user();
        $dados = $request->validated();
        $latitude = null;
        if (isset($dados['latitude'])) {
            $latitude = (float) $dados['latitude'];
        }
        $longitude = null;
        if (isset($dados['longitude'])) {
            $longitude = (float) $dados['longitude'];
        }
        $dto = new NovoPrestadorDTO(
            descricao: $dados['descricao'],
            instagram: $dados['instagram'] ?? null,
            cidadeID: (int) $dados['cidade_id'],
            atendeCidadeToda: $request->boolean('atende_cidade_toda'),
            latitude: $latitude,
            longitude: $longitude,
            especialidades: $dados['especialidades'],
            bairros: $dados['bairros'] ?? [],
        );
        $prestador = $tornaPrestador->executa($usuario, $dto);
        $prestador->load(['usuario', 'cidade.estado', 'bairros', 'especialidades'])
            ->loadAvg('avaliacoes', 'nota')->loadCount('avaliacoes');

        return ResumoPrestadorResource::make($prestador)->response()->setStatusCode(201);
    }
}
