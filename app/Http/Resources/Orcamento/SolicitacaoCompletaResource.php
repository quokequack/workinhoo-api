<?php

namespace App\Http\Resources\Orcamento;

use App\Models\Avaliacao\Avaliacao;
use App\Models\Orcamento\PrestadorOrcamento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PrestadorOrcamento */
class SolicitacaoCompletaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $solicitacao = $this->resource;
        $solicitacao->loadMissing(['prestador.usuario', 'prestador.cidade', 'solicitante', 'especialidadePrestador', 'acordo.recibo', 'avaliacoes.usuario']);
        $status = 'aguardando';
        if ($solicitacao->valor !== null || $solicitacao->observacao_prestador !== null) {
            $status = 'respondida';
        }
        if ($solicitacao->aceito === true) {
            $status = 'aceita';
        }
        if ($solicitacao->aceito === false) {
            $status = 'recusada';
        }
        if ($solicitacao->cancelado_em) {
            $status = 'cancelada';
        }
        if ($solicitacao->acordo?->finalizado) {
            $status = 'concluida';
        }
        $contato = in_array($status, ['aceita', 'concluida'], true);
        $cliente = $solicitacao->solicitante;
        $profissional = $solicitacao->prestador->usuario;
        $recibo = $solicitacao->acordo?->recibo;
        $avaliacoes = $solicitacao->avaliacoes;

        return ['id' => $solicitacao->id, 'papel' => $request->user()?->id === $solicitacao->solicitante_id ? 'contratador' : 'prestador', 'status' => $status,
            'criadaEm' => $solicitacao->created_at?->toISOString(), 'especialidade' => $solicitacao->especialidadePrestador->nome, 'servico' => $solicitacao->servico,
            'descricao' => $solicitacao->descricao, 'cidade' => $solicitacao->cidade ?? $solicitacao->prestador->cidade->nome ?? '', 'bairro' => $solicitacao->bairro ?? '',
            'horarios' => $solicitacao->horarios ?? [], 'anexos' => array_map(fn ($i) => url('/api/orcamentos/'.$solicitacao->id.'/anexos/'.$i), array_keys($solicitacao->anexos ?? [])),
            'contratador' => ['uuid' => $cliente->uuid, 'nome' => $cliente->nome, 'foto' => url('/api/usuarios/'.$cliente->id.'/foto'), 'contato' => $contato ? $cliente->contato : ''],
            'prestador' => ['id' => $solicitacao->prestador_id, 'uuid' => $profissional->uuid, 'nome' => $profissional->nome, 'foto' => route('prestadores.foto', $solicitacao->prestador_id), 'contato' => $contato ? $profissional->contato : '', 'profissao' => $solicitacao->especialidadePrestador->nome],
            'resposta' => $solicitacao->valor === null ? null : ['valor' => (float) $solicitacao->valor, 'observacao' => $solicitacao->observacao_prestador ?? '', 'respondidaEm' => $solicitacao->respondido_em?->toISOString() ?? $solicitacao->updated_at?->toISOString()],
            'decididaEm' => $solicitacao->decidido_em?->toISOString(), 'finalizadaEm' => $solicitacao->acordo?->finalizado ? $solicitacao->acordo->updated_at?->toISOString() : null, 'canceladaEm' => $solicitacao->cancelado_em?->toISOString(),
            'acordoId' => $solicitacao->acordo?->id, 'reciboId' => $recibo?->id,
            'avaliacaoDoContratador' => $this->avaliacao($avaliacoes->firstWhere('usuario_id', $cliente->id)),
            'avaliacaoDoPrestador' => $this->avaliacao($avaliacoes->firstWhere('usuario_id', $profissional->id))];
    }

    private function avaliacao(?Avaliacao $avaliacao): ?array
    {
        if (! $avaliacao) {
            return null;
        }

        return ['id' => $avaliacao->id, 'nota' => $avaliacao->nota, 'texto' => $avaliacao->comentario ?? '', 'autor' => $avaliacao->usuario->nome, 'avatarUrl' => url('/api/usuarios/'.$avaliacao->usuario_id.'/foto'), 'data' => $avaliacao->created_at?->toISOString(), 'tags' => $avaliacao->tags ?? []];
    }
}
