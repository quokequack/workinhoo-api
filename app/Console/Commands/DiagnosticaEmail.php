<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\Smtp\SmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Throwable;

class DiagnosticaEmail extends Command
{
    protected $signature = 'mail:diagnostico {processo=manual}';

    protected $description = 'Exibe a configuração efetiva de e-mail sem credenciais ou envio de mensagens';

    public function handle(): int
    {
        $mailer = config('mail.default');
        $transport = null;
        $erroTransporte = null;

        try {
            $transport = Mail::mailer($mailer)->getSymfonyTransport();
        } catch (Throwable $exception) {
            $erroTransporte = $exception::class;
        }

        $stream = $transport instanceof SmtpTransport ? $transport->getStream() : null;

        $this->line(json_encode([
            'evento' => 'mail_configuracao',
            'processo' => $this->argument('processo'),
            'ambiente' => app()->environment(),
            'config_cache' => app()->configurationIsCached(),
            'mailer' => $mailer,
            'erro_transporte' => $erroTransporte,
            'host_config' => config("mail.mailers.{$mailer}.host"),
            'porta_config' => config("mail.mailers.{$mailer}.port"),
            'host_transporte' => $stream instanceof SocketStream ? $stream->getHost() : null,
            'porta_transporte' => $stream instanceof SocketStream ? $stream->getPort() : null,
            'mail_host_no_processo' => getenv('MAIL_HOST') !== false,
            'mail_port_no_processo' => getenv('MAIL_PORT') !== false,
            'commit' => getenv('VERCEL_GIT_COMMIT_SHA') ?: null,
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
