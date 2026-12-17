<?php

use App\Models\Usuario\Usuario;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\UnableToWriteFile;

beforeEach(function () {
    $this->s3 = new MockHandler;
    $this->s3Recusado = new RequestException(
        'Upload denied',
        new Request('PUT', 'https://storage.example.test/storage/v1/s3/uploads-test/foto.jpg'),
        new Response(403, ['Content-Type' => 'application/xml'], '<Error><Code>AccessDenied</Code><Message>Upload denied</Message></Error>'),
    );
    config(['filesystems.disks.avatars' => [
        ...config('filesystems.disks.s3'),
        'key' => 'test-access-key',
        'secret' => 'test-secret-key',
        'region' => 'sa-east-1',
        'bucket' => 'uploads-test',
        'endpoint' => 'https://storage.example.test/storage/v1/s3',
        'use_path_style_endpoint' => true,
        'root' => 'avatars',
        'http_handler' => $this->s3,
    ]]);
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
