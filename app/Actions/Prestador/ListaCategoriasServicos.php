<?php

namespace App\Actions\Prestador;

use App\Models\Prestador\CategoriaServico;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ListaCategoriasServicos
{
    public function executa(): Collection
    {
        $prestadoresPorCategoria = DB::table('prestador_especialidades')
            ->join('especialidades', 'especialidades.id', '=', 'prestador_especialidades.especialidade_id')
            ->join('prestadores', 'prestadores.id', '=', 'prestador_especialidades.prestador_id')
            ->join('usuarios', 'usuarios.id', '=', 'prestadores.usuario_id')
            ->whereNull('usuarios.excluido_em')
            ->whereColumn('especialidades.categoria_id', 'categorias_servicos.id')
            ->selectRaw('COUNT(DISTINCT prestador_especialidades.prestador_id)');

        return CategoriaServico::query()->with(['especialidades' => fn ($query) => $query->orderBy('nome')->orderBy('id')])
            ->withCount('especialidades')->addSelect(['qtd_prestadores' => $prestadoresPorCategoria])
            ->orderBy('nome')->orderBy('id')->get();
    }
}
