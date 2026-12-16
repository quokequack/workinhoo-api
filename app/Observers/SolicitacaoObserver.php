<?php

namespace App\Observers;

use App\Models\Orcamento\PrestadorOrcamento;
use App\Services\NotificacoesService;

class SolicitacaoObserver
{
    public function __construct(private NotificacoesService $notificacoes) {}

    public function created(PrestadorOrcamento $solicitacao): void
    {
        $this->notificacoes->novaSolicitacao($solicitacao);
    }

    public function updated(PrestadorOrcamento $solicitacao): void
    {
        $this->notificacoes->solicitacaoAlterada($solicitacao);
    }
}
