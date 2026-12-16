<?php

namespace App\Actions\Orcamento;

use App\Enums\Orcamento\StatusSolicitacao;
use App\Models\Orcamento\PrestadorOrcamento;
use App\Models\Usuario\Usuario;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ListaMinhasSolicitacoes
{
    public function executa(Usuario $usuario, array $filtros): LengthAwarePaginator
    {
        $query = PrestadorOrcamento::query()->where('solicitante_id', $usuario->id)
            ->with(['prestador.usuario', 'especialidadePrestador', 'acordo']);

        if (! empty($filtros['status'])) {
            $this->filtraStatus($query, StatusSolicitacao::from($filtros['status']));
        }

        return $query->latest('created_at')->latest('id')->paginate(12)->withQueryString();
    }

    private function filtraStatus(Builder $query, StatusSolicitacao $status): void
    {
        if ($status === StatusSolicitacao::Cancelada) {
            $query->whereNotNull('cancelado_em');

            return;
        }
        $query->whereNull('cancelado_em');
        if ($status === StatusSolicitacao::Concluida) {
            $query->whereHas('acordo', fn (Builder $acordos) => $acordos->where('finalizado', true));

            return;
        }

        $query->whereDoesntHave('acordo', fn (Builder $acordos) => $acordos->where('finalizado', true));

        if ($status === StatusSolicitacao::Aceita) {
            $query->where('aceito', true);

            return;
        }

        if ($status === StatusSolicitacao::Recusada) {
            $query->where('aceito', false);

            return;
        }

        $query->whereNull('aceito');
        if ($status === StatusSolicitacao::Respondida) {
            $query->where(function (Builder $respostas) {
                $respostas->whereNotNull('valor')->orWhereNotNull('observacao_prestador');
            });

            return;
        }

        $query->whereNull('valor')->whereNull('observacao_prestador');
    }
}
