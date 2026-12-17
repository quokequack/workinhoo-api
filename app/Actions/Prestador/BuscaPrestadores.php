<?php

namespace App\Actions\Prestador;

use App\Actions\Localizacao\ResolveLocalizacaoBusca;
use App\Models\Localizacao\Bairro;
use App\Models\Prestador\Prestador;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BuscaPrestadores
{
    public function __construct(private ResolveLocalizacaoBusca $resolveLocalizacao) {}

    public function executa(array $filtros, ?int $usuarioId = null): LengthAwarePaginator
    {
        $query = $this->consulta($filtros, $usuarioId);
        $ordem = $filtros['ordem'] ?? 'relevancia';
        if ($ordem === 'nota') {
            $query->orderByRaw('avaliacoes_avg_nota DESC NULLS LAST');
        }
        if ($ordem === 'avaliacoes') {
            $query->orderByDesc('avaliacoes_count');
        }
        if ($ordem === 'preco') {
            $query->orderByRaw('preco_base_minimo ASC NULLS LAST');
        }
        if ($ordem === 'distancia') {
            if (! isset($filtros['latitude'],$filtros['longitude'])) {
                throw ValidationException::withMessages(['latitude' => 'Ative sua localização para ordenar por distância.']);
            }
            $query->orderByRaw('distancia_km ASC NULLS LAST');
        }

        return $query->orderBy('id')->paginate(12)->withQueryString();
    }

    public function top10(array $filtros, ?int $usuarioId = null): Collection
    {
        return $this->consulta($filtros, $usuarioId)->orderByRaw('avaliacoes_avg_nota DESC NULLS LAST')
            ->orderByDesc('avaliacoes_count')->orderBy('id')->limit(10)->get();
    }

    public function buscaDestaques(array $filtros, ?int $usuarioId = null): Collection
    {
        return $this->consulta($filtros, $usuarioId)
            ->where(function (Builder $query) {
                $query->has('avaliacoes')
                    ->orWhereHas('acordos', fn (Builder $acordos) => $acordos->where('finalizado', true));
            })
            ->orderByRaw('avaliacoes_avg_nota DESC NULLS LAST')
            ->orderByDesc('qtd_servicos_concluidos')
            ->orderByDesc('avaliacoes_count')->orderBy('id')->limit(10)->get();
    }

    private function consulta(array $filtros, ?int $usuarioId): Builder
    {
        $filtros = $this->resolveLocalizacao->executa($filtros);
        $query = Prestador::query()->whereHas('usuario', fn (Builder $usuario) => $usuario->whereNull('excluido_em'))->with(['usuario', 'cidade.estado', 'bairros', 'especialidades'])
            ->withAvg('avaliacoes', 'nota')->withCount('avaliacoes')
            ->withCount(['solicitacoesOrcamento as qtd_servicos_concluidos' => fn (Builder $solicitacoes) => $solicitacoes
                ->whereHas('acordo', fn (Builder $acordos) => $acordos->where('finalizado', true))]);
        if ($usuarioId !== null) {
            $query->where('usuario_id', '!=', $usuarioId);
        }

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

        $precos = DB::table('prestador_especialidades')->selectRaw('MIN(preco_base)')->whereColumn('prestador_id', 'prestadores.id');
        $query->addSelect(['preco_base_minimo' => $precos]);
        if (isset($filtros['nota_min']) && (float) $filtros['nota_min'] > 0) {
            $query->whereHas('avaliacoes', fn (Builder $avaliacoes) => $avaliacoes->select('prestador_id')->groupBy('prestador_id')->havingRaw('AVG(nota) >= ?', [$filtros['nota_min']]));
        }
        if (isset($filtros['latitude'],$filtros['longitude'])) {
            $latitude = (float) $filtros['latitude'];
            $longitude = (float) $filtros['longitude'];
            $coseno = 'COS(RADIANS(?))*COS(RADIANS(latitude))*COS(RADIANS(longitude)-RADIANS(?))+SIN(RADIANS(?))*SIN(RADIANS(latitude))';
            $distancia = '6371*ACOS(CASE WHEN ('.$coseno.') > 1 THEN 1 WHEN ('.$coseno.') < -1 THEN -1 ELSE ('.$coseno.') END)';
            $query->selectRaw($distancia.' as distancia_km', [$latitude, $longitude, $latitude, $latitude, $longitude, $latitude, $latitude, $longitude, $latitude]);
        }

        return $query;
    }
}
