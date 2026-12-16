<?php

namespace App\Observers;

use App\Models\Avaliacao\Avaliacao;
use App\Services\NotificacoesService;

class AvaliacaoObserver
{
    public function __construct(private NotificacoesService $notificacoes) {}

    public function created(Avaliacao $avaliacao): void
    {
        $this->notificacoes->avaliacaoRecebida($avaliacao);
    }
}
