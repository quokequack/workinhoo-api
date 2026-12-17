<?php

namespace App\Support\Storage;

use Aws\Exception\AwsException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use League\Flysystem\UnableToWriteFile;
use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\StreamHandler;
use Throwable;

final readonly class RegistraFalhaDeEscrita
{
    public function executa(UnableToWriteFile $exception, Request $request): void
    {
        $causas = [];
        for ($causa = $exception; $causa !== null; $causa = $causa->getPrevious()) {
            $causas[] = $this->detalhaCausa($causa);
        }

        $s3 = config('filesystems.disks.s3');
        $endpoint = (string) ($s3['endpoint'] ?? '');

        // O canal padrão pode gravar em arquivo ou filtrar erros fora dos logs do contêiner.
        Log::build([
            'driver' => 'monolog',
            'handler' => StreamHandler::class,
            'handler_with' => ['stream' => 'php://stderr'],
            'formatter' => JsonFormatter::class,
            'level' => 'error',
        ])->error('storage_falha_escrita', [
            'request_id' => $request->header('x-vercel-id') ?? $request->header('x-request-id'),
            'metodo' => $request->method(),
            'rota' => $request->path(),
            'filesystem_default' => config('filesystems.default'),
            'config_cache' => app()->configurationIsCached(),
            's3' => [
                'endpoint_host' => parse_url($endpoint, PHP_URL_HOST),
                'endpoint_path' => parse_url($endpoint, PHP_URL_PATH),
                'regiao' => $s3['region'] ?? null,
                'bucket' => $s3['bucket'] ?? null,
                'path_style' => (bool) ($s3['use_path_style_endpoint'] ?? false),
                'chave_configurada' => ! empty($s3['key']),
                'segredo_configurado' => ! empty($s3['secret']),
            ],
            'causas' => $causas,
        ]);
    }

    private function detalhaCausa(Throwable $exception): array
    {
        $detalhes = ['tipo' => $exception::class];
        if ($exception instanceof AwsException) {
            $detalhes['codigo_aws'] = $exception->getAwsErrorCode();
            $detalhes['http_status'] = $exception->getStatusCode();
            $detalhes['request_id_aws'] = $exception->getAwsRequestId();
        }

        if ($exception instanceof RequestException || $exception instanceof ConnectException) {
            $detalhes['curl_errno'] = $exception->getHandlerContext()['errno'] ?? null;
        }

        return $detalhes;
    }
}
