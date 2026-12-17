<?php

use App\Models\Usuario\Usuario;
use Aws\Handler\Guzzle\GuzzleHandler;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Log\LogManager;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\UnableToWriteFile;
use Monolog\Handler\TestHandler;
use Monolog\Logger;

beforeEach(function () {
    $this->s3 = new MockHandler;
    $this->s3Recusado = new RequestException(
        'Upload denied',
        new Request('PUT', 'https://storage.example.test/storage/v1/s3/uploads-test/foto.jpg'),
        new Response(403, ['Content-Type' => 'application/xml'], '<Error><Code>AccessDenied</Code><Message>Upload denied</Message></Error>'),
    );
    $s3 = [
        ...config('filesystems.disks.s3'),
        'key' => 'test-access-key',
        'secret' => 'test-secret-key',
        'region' => 'sa-east-1',
        'bucket' => 'uploads-test',
        'endpoint' => 'https://storage.example.test/storage/v1/s3',
        'use_path_style_endpoint' => true,
        'http_handler' => new GuzzleHandler(new Client(['handler' => $this->s3])),
    ];
    config([
        'filesystems.disks.s3' => $s3,
        'filesystems.disks.avatars' => [...$s3, 'root' => 'avatars'],
    ]);
    Storage::forgetDisk('avatars');
});

test('salva foto no s3 sem criar pastas antes do upload', function () {
    $this->s3->append(new Response(200, ['ETag' => '"uploaded"']));
    $usuario = Usuario::factory()->create(['path_foto' => '']);

    $this->actingAs($usuario)->postJson('/api/perfil/foto', [
        'foto' => UploadedFile::fake()->image('foto.jpg'),
    ])->assertOk();

    expect($usuario->fresh()->path_foto)->toBeString()->not->toBeEmpty()
        ->and($this->s3->getLastRequest()->getMethod())->toBe('PUT')
        ->and($this->s3->getLastRequest()->getUri()->getPath())
        ->toBe('/storage/v1/s3/uploads-test/avatars/'.$usuario->fresh()->path_foto);
});

test('falha do s3 retorna erro e preserva a foto anterior da conta', function () {
    Exceptions::fake();
    $this->s3->append(
        $this->s3Recusado,
        new Response(204),
    );
    $usuario = Usuario::factory()->create(['path_foto' => 'foto-anterior.jpg']);

    $this->actingAs($usuario)->postJson('/api/perfil/foto', [
        'foto' => UploadedFile::fake()->image('foto.jpg'),
    ])->assertStatus(503)
        ->assertExactJson(['message' => 'Não foi possível salvar o arquivo. Tente novamente mais tarde.']);

    expect($usuario->fresh()->path_foto)->toBe('foto-anterior.jpg')
        ->and($this->s3->getLastRequest()->getMethod())->toBe('PUT');
    Exceptions::assertReported(UnableToWriteFile::class);
});

test('cadastro nao cria conta quando o s3 recusa salvar a foto', function () {
    Exceptions::fake();
    $this->s3->append($this->s3Recusado);

    $this->postJson('/api/signup', [
        'usuario' => [
            'nome' => 'Teste de upload',
            'email' => 'upload@example.test',
            'senha' => 'senha123',
            'contato' => '82999999999',
            'foto' => UploadedFile::fake()->image('foto.jpg'),
            'is_prestador' => false,
        ],
    ])->assertStatus(503);

    $this->assertDatabaseMissing('usuarios', ['email' => 'upload@example.test']);
    Exceptions::assertReported(UnableToWriteFile::class);
});

test('falha de upload registra causa do s3 mesmo com logging padrao desativado', function () {
    config(['logging.default' => 'null', 'logging.channels.stderr.level' => 'emergency']);
    $logs = new TestHandler;
    $logger = Mockery::mock(LogManager::class, [app()])->makePartial();
    $logger->shouldReceive('build')->once()->andReturn(new Logger('storage-test', [$logs]));
    Log::swap($logger);
    $this->s3->append($this->s3Recusado);
    $usuario = Usuario::factory()->create(['path_foto' => 'foto-anterior.jpg']);

    $this->actingAs($usuario)->withHeader('X-Vercel-Id', 'upload-request-test')
        ->postJson('/api/perfil/foto', ['foto' => UploadedFile::fake()->image('foto.jpg')])
        ->assertStatus(503)->assertJsonMissingPath('causas');

    expect($logs->getRecords())->toHaveCount(1);
    $registro = $logs->getRecords()[0];
    expect($registro->message)->toBe('storage_falha_escrita')
        ->and($registro->context['request_id'])->toBe('upload-request-test')
        ->and($registro->context['rota'])->toBe('api/perfil/foto')
        ->and($registro->context['s3']['endpoint_host'])->toBe('storage.example.test')
        ->and($registro->context['s3']['bucket'])->toBe('uploads-test')
        ->and(array_column($registro->context['causas'], 'codigo_aws'))->toContain('AccessDenied')
        ->and(array_column($registro->context['causas'], 'http_status'))->toContain(403);
    $conteudo = json_encode($registro->context, JSON_THROW_ON_ERROR);
    expect($conteudo)->not->toContain('test-secret-key', 'test-access-key', 'Authorization', 'AWS4-HMAC-SHA256');
});

test('diagnostico de upload identifica falha de dns sem registrar mensagem com credenciais', function () {
    $logs = new TestHandler;
    $logger = Mockery::mock(LogManager::class, [app()])->makePartial();
    $logger->shouldReceive('build')->once()->andReturn(new Logger('storage-test', [$logs]));
    Log::swap($logger);
    $this->s3->append(new ConnectException(
        'Falha de DNS usando test-access-key e test-secret-key',
        new Request('PUT', 'https://storage.example.test/storage/v1/s3/uploads-test/foto.jpg'),
        null,
        ['errno' => 6],
    ));
    config(['filesystems.disks.avatars.retries' => 0]);
    $usuario = Usuario::factory()->create();

    $this->actingAs($usuario)->postJson('/api/perfil/foto', ['foto' => UploadedFile::fake()->image('foto.jpg')])
        ->assertStatus(503);

    expect($logs->getRecords())->toHaveCount(1);
    $contexto = $logs->getRecords()[0]->context;
    expect(array_column($contexto['causas'], 'curl_errno'))->toContain(6)
        ->and(json_encode($contexto, JSON_THROW_ON_ERROR))->not->toContain('test-access-key', 'test-secret-key');
});
