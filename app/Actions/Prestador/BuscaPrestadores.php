<?php

namespace App\Actions\Prestador;

use App\Models\Localizacao\Bairro;
use App\Models\Prestador\Prestador;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class BuscaPrestadores
{
    public function executa(array $filtros): LengthAwarePaginator
    {
        $query = Prestador::query()->with(['usuario', 'cidade.estado', 'bairros', 'especialidades'])
            ->withAvg('avaliacoes', 'nota')->withCount('avaliacoes');

        if (! empty($filtros['q'])) {
            $termo = '%'.mb_strtolower(trim($filtros['q'])).'%';
            $query->where(function (Builder $query) use ($termo) {
                $query->whereHas('usuario', fn (Builder $usuario) => $usuario->whereRaw('LOWER(nome) LIKE ?', [$termo]))
                    ->orWhereHas('especialidades', fn (Builder $especialidade) => $especialidade->whereRaw('LOWER(nome) LIKE ?', [$termo]));
            });
        }

        if (! empty($filtros['cidade_id'])) {
            $query->where('cidade_id', $filtros['cidade_id']);
        }

        if (! empty($filtros['bairro_id'])) {
            $bairro = Bairro::query()->findOrFail($filtros['bairro_id']);
            $query->where('cidade_id', $bairro->cidade_id)
                ->where(function (Builder $query) use ($bairro) {
                    $query->where('atende_cidade_toda', true)
                        ->orWhereHas('bairros', fn (Builder $bairros) => $bairros->whereKey($bairro->id));
                });
        }

        if (! empty($filtros['especialidade_id'])) {
            $query->whereHas('especialidades', fn (Builder $especialidade) => $especialidade->whereKey($filtros['especialidade_id']));
        }

        return $query->orderBy('id')->paginate(12)->withQueryString();
    }
}
