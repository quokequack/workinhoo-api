<?php

namespace App\Services;

use App\Models\Avaliacao\Avaliacao;
use App\Models\Notificacao;
use App\Models\Orcamento\PrestadorOrcamento;

class NotificacoesService
{
    public function novaSolicitacao(PrestadorOrcamento $solicitacao): void
    {
        $this->enviar($solicitacao->prestador->usuario_id, $solicitacao->id,
            'nova-solicitacao', 'Nova solicitação de orçamento', 'Um cliente solicitou um orçamento para seus serviços.');
    }

    public function solicitacaoAlterada(PrestadorOrcamento $solicitacao): void
    {
        if ($solicitacao->wasChanged('cancelado_em') && $solicitacao->cancelado_em !== null) {
            $this->enviar($solicitacao->prestador->usuario_id, $solicitacao->id,
                'solicitacao-cancelada', 'Solicitação cancelada', 'O cliente cancelou esta solicitação.');

            return;
        }

        if ($solicitacao->wasChanged('aceito') && $solicitacao->aceito !== null) {
            $this->notificarDecisao($solicitacao);

            return;
        }

        $respostaAlterada = $solicitacao->wasChanged(['valor', 'observacao_prestador'])
            && $solicitacao->aceito === null && $solicitacao->cancelado_em === null;
        if ($respostaAlterada) {
            $this->enviar($solicitacao->solicitante_id, $solicitacao->id,
                'orcamento-recebido', 'Você recebeu um orçamento', 'O prestador respondeu à sua solicitação.');
        }
    }

    public function servicoConcluido(PrestadorOrcamento $solicitacao): void
    {
        $participantes = [$solicitacao->solicitante_id, $solicitacao->prestador->usuario_id];
        foreach (array_unique($participantes) as $usuarioId) {
            $this->enviar($usuarioId, $solicitacao->id,
                'servico-concluido', 'Serviço concluído', 'O serviço foi finalizado e o recibo está disponível.');
            $this->enviar($usuarioId, $solicitacao->id,
                'avaliar', 'Como foi sua experiência?', 'Você já pode avaliar a outra parte deste serviço.');
        }
    }

    public function avaliacaoRecebida(Avaliacao $avaliacao): void
    {
        $usuarioId = $avaliacao->avaliado_id;
        if ($usuarioId === null) {
            $usuarioId = $avaliacao->prestador->usuario_id;
        }
        $this->enviar($usuarioId, $avaliacao->solicitacao_id,
            'avaliacao-recebida', 'Você recebeu uma avaliação', 'Uma nova avaliação foi registrada para você.');
    }

    private function notificarDecisao(PrestadorOrcamento $solicitacao): void
    {
        if ($solicitacao->aceito) {
            $this->enviar($solicitacao->prestador->usuario_id, $solicitacao->id,
                'orcamento-aceito', 'Orçamento aceito', 'O cliente aceitou seu orçamento.');

            return;
        }

        $this->enviar($solicitacao->prestador->usuario_id, $solicitacao->id,
            'orcamento-recusado', 'Orçamento recusado', 'O cliente recusou seu orçamento.');
    }

    private function enviar(int $usuarioId, ?int $solicitacaoId, string $tipo, string $titulo, string $texto): void
    {
        Notificacao::query()->create([
            'usuario_id' => $usuarioId, 'solicitacao_id' => $solicitacaoId,
            'tipo' => $tipo, 'titulo' => $titulo, 'texto' => $texto,
        ]);
    }
}
