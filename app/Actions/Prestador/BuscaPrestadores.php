<?php

namespace App\Actions\Prestador;

use App\Actions\Localizacao\ResolveLocalizacaoBusca;
use App\Models\Localizacao\Bairro;
use App\Models\Prestador\Prestador;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class BuscaPrestadores
{
    public function __construct(private ResolveLocalizacaoBusca $resolveLocalizacao) {}

    public function executa(array $filtros): LengthAwarePaginator
    {
        return $this->consulta($filtros)->orderBy('id')->paginate(12)->withQueryString();
    }

    public function top10(array $filtros): Collection
    {
        return $this->consulta($filtros)->orderByRaw('avaliacoes_avg_nota DESC NULLS LAST')
            ->orderByDesc('avaliacoes_count')->orderBy('id')->limit(10)->get();
    }

    public function buscaDestaques(array $filtros): Collection
    {
        return $this->consulta($filtros)
            ->where(function (Builder $query) {
                $query->has('avaliacoes')
                    ->orWhereHas('acordos', fn (Builder $acordos) => $acordos->where('finalizado', true));
            })
            ->orderByRaw('avaliacoes_avg_nota DESC NULLS LAST')
            ->orderByDesc('qtd_servicos_concluidos')
            ->orderByDesc('avaliacoes_count')->orderBy('id')->limit(10)->get();
    }

    private function consulta(array $filtros): Builder
    {
        $filtros = $this->resolveLocalizacao->executa($filtros);
        $query = Prestador::query()->with(['usuario', 'cidade.estado', 'bairros', 'especialidades'])
            ->withAvg('avaliacoes', 'nota')->withCount('avaliacoes')
            ->withCount(['solicitacoesOrcamento as qtd_servicos_concluidos' => fn (Builder $solicitacoes) => $solicitacoes
                ->whereHas('acordo', fn (Builder $acordos) => $acordos->where('finalizado', true))]);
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

        if (! empty($filtros['categoria_id'])) {
            $query->whereHas('especialidades', fn (Builder $especialidades) => $especialidades->where('categoria_id', $filtros['categoria_id']));
        }

        return $query;
    }
}
