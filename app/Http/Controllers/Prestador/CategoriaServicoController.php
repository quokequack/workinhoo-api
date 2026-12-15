<?php

namespace App\Http\Controllers\Prestador;

use App\Actions\Prestador\ListaCategoriasServicos;
use App\Http\Resources\Prestador\CategoriaServicoResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoriaServicoController
{
    public function index(ListaCategoriasServicos $lista): AnonymousResourceCollection
    {
        return CategoriaServicoResource::collection($lista->executa());
    }
}
