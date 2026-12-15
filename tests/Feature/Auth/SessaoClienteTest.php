<?php

use App\Models\Localizacao\Cidade;
use App\Models\Prestador\Especialidade;
use App\Models\Usuario\Usuario;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Auth;

test('sessao por cookies preserva login ao alternar endpoints de conta e servicos apos conversao', function () {
    $this->app['env'] = 'local';
    config([
        'session.driver' => 'database',
        'session.domain' => null,
        'session.secure' => false,
        'sanctum.stateful' => ['localhost'],
    ]);
    $this->withMiddleware(VerifyCsrfToken::class)->withCredentials();
    $cliente = Usuario::factory()->create(['email' => 'sessao@example.test', 'password' => 'senha-sessao']);
    $cidade = Cidade::factory()->create();
    $especialidade = Especialidade::factory()->create();
    $cookies = [];

    $requisitar = function (string $metodo, string $url, array $dados = [], bool $enviarCsrf = true) use (&$cookies) {
        Auth::forgetGuards();
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $headers = ['Origin' => 'http://localhost', 'Referer' => 'http://localhost/'];
        if ($enviarCsrf && isset($cookies['XSRF-TOKEN'])) {
            $headers['X-XSRF-TOKEN'] = $cookies['XSRF-TOKEN'];
        }

        $response = $this->withUnencryptedCookies($cookies)->json($metodo, $url, $dados, $headers);
        foreach ($response->headers->getCookies() as $cookie) {
            $cookies[$cookie->getName()] = $cookie->getValue();
        }

        return $response;
    };

    $requisitar('GET', '/sanctum/csrf-cookie')->assertNoContent();
    $requisitar('POST', '/api/auth/login', ['credencial' => $cliente->email, 'senha' => 'senha-sessao'])->assertOk();
    $requisitar('GET', '/api/orcamentos/minhas-solicitacoes')->assertOk()->assertJsonCount(0, 'data');
    $requisitar('POST', '/api/prestadores', [
        'descricao' => 'Serviços profissionais',
        'cidade_id' => $cidade->id,
        'atende_cidade_toda' => true,
        'especialidades' => [$especialidade->id => []],
    ])->assertCreated();
    $requisitar('GET', '/api/auth/me')->assertOk()->assertJsonPath('is_prestador', true)->assertJsonPath('uuid', $cliente->uuid);
    $requisitar('GET', '/api/orcamentos/minhas-solicitacoes')->assertOk()->assertJsonCount(0, 'data');
    $requisitar('GET', '/api/auth/me')->assertOk()->assertJsonPath('is_prestador', true);
    $requisitar('POST', '/api/auth/logout', [], false)->assertStatus(419);
    $requisitar('GET', '/api/orcamentos/minhas-solicitacoes')->assertOk();
    $requisitar('POST', '/api/auth/logout')->assertNoContent();
    $requisitar('GET', '/api/orcamentos/minhas-solicitacoes')->assertUnauthorized();
    $requisitar('GET', '/api/auth/me')->assertUnauthorized();
});
