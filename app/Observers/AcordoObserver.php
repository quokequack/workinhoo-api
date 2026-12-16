<?php

namespace App\Observers;

use App\Models\Orcamento\Acordo;
use App\Services\NotificacoesService;

class AcordoObserver
{
    public function __construct(private NotificacoesService $notificacoes) {}

    public function updated(Acordo $acordo): void
    {
        $finalizadoAgora = $acordo->wasChanged('finalizado') && $acordo->finalizado;
        if ($finalizadoAgora) {
            $this->notificacoes->servicoConcluido($acordo->orcamento);
        }
    }
}
