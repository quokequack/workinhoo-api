<?php

namespace App\Http\Controllers\Prestador;

use App\Http\Requests\Prestador\ListaEspecialidadesRequest;
use App\Http\Resources\Prestador\ListaEspecialidadeResource;
use App\Models\Prestador\Especialidade;
use Illuminate\Http\Resources\Json\JsonResource;

class EspecialidadeController
{
    public function index(ListaEspecialidadesRequest $request): JsonResource
    {
        $query = Especialidade::query()->orderBy('nome');
        if ($request->filled('categoria_id')) {
            $query->where('categoria_id', $request->integer('categoria_id'));
        }

        return ListaEspecialidadeResource::collection($query->get());
    }
}
