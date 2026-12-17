<?php

use App\Events\Orcamento\NovaSolicitacaoOrcamentoEvent;
use App\Events\RecuperarSenhaEvent;
use App\Events\VerificarEmailEvent;
use App\Mail\Orcamento\NovaSolicitacaoOrcamentoMailable;
use App\Mail\RecuperarSenhaMailable;
use App\Mail\VerificarEmailMailable;
use Illuminate\Support\Facades\Mail;

test('cada evento enfileira apenas um email', function (object $evento, string $mailable) {
    Mail::fake();

    event($evento);

    Mail::assertQueued($mailable, 1);
    Mail::assertQueuedCount(1);
    Mail::assertNothingSent();
})->with([
    'recuperacao de senha' => [
        new RecuperarSenhaEvent('usuario@example.com', 'Maria', '12345678'),
        RecuperarSenhaMailable::class,
    ],
    'verificacao de email' => [
        new VerificarEmailEvent('usuario@example.com', 'Maria', '12345678'),
        VerificarEmailMailable::class,
    ],
    'nova solicitacao de orcamento' => [
        new NovaSolicitacaoOrcamentoEvent('prestador@example.com', 'Maria'),
        NovaSolicitacaoOrcamentoMailable::class,
    ],
]);
