<?php

use App\Models\Avaliacao\Avaliacao;
use App\Models\Localizacao\Bairro;
use App\Models\Localizacao\Cidade;
use App\Models\Localizacao\Estado;
use App\Models\Prestador\Especialidade;
use App\Models\Prestador\Prestador;
use App\Models\Usuario\Usuario;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
    config(['services.geocodificacao.reverse_url' => 'https://geocodificacao.test/reverse']);

    $estado = Estado::factory()->create(['uf' => 'SP']);
    $this->cidade = Cidade::factory()->create([
        'nome' => 'São Paulo', 'slug' => 'sao-paulo', 'codigo_ibge' => 3550308, 'estado_id' => $estado->id,
    ]);
    $this->bairro = Bairro::factory()->create(['nome' => 'Sé', 'slug' => 'se', 'cidade_id' => $this->cidade->id]);
    $this->enderecoCep = ['ibge' => '3550308', 'bairro' => 'Sé'];
    $this->enderecoAtual = ['address' => [
        'city' => 'São Paulo', 'suburb' => 'Sé', 'ISO3166-2-lvl4' => 'BR-SP', 'country_code' => 'br',
    ]];
});

function prestadorNoBairro(Bairro $bairro): Prestador
{
    $prestador = Prestador::factory()->create(['cidade_id' => $bairro->cidade_id]);
    $prestador->bairros()->attach($bairro);

    return $prestador;
}

test('busca por cep com ou sem mascara respeita area atendida e filtros', function (string $cep) {
    Http::fake(['viacep.com.br/*' => Http::response($this->enderecoCep)]);
    $especialidade = Especialidade::factory()->create();
    $local = prestadorNoBairro($this->bairro);
    $local->especialidades()->attach($especialidade);
    $cidadeToda = Prestador::factory()->create(['cidade_id' => $this->cidade->id, 'atende_cidade_toda' => true]);
    $cidadeToda->especialidades()->attach($especialidade);
    prestadorNoBairro($this->bairro);
    Prestador::factory()->create(['cidade_id' => $this->cidade->id]);
    Prestador::factory()->create(['atende_cidade_toda' => true]);

    $response = $this->getJson('/api/prestadores?'.http_build_query(['cep' => $cep, 'especialidade_id' => $especialidade->id]))
        ->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.per_page', 12);

    expect(array_column($response->json('data'), 'id'))->toBe([$local->id, $cidadeToda->id]);
    Http::assertSent(fn (Request $request) => $request->url() === 'https://viacep.com.br/ws/01001000/json/');
})->with(['01001000', '01001-000']);

test('cep geral sem bairro busca somente na cidade resolvida', function () {
    Http::fake(['viacep.com.br/*' => Http::response(['ibge' => '3550308', 'bairro' => ''])]);
    $prestador = Prestador::factory()->create(['cidade_id' => $this->cidade->id]);
    Prestador::factory()->create(['atende_cidade_toda' => true]);

    $this->getJson('/api/prestadores?cep=01001000')->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $prestador->id);
});

test('busca por localizacao atual resolve cidade e bairro sem usar centroides', function () {
    Http::fake(['geocodificacao.test/*' => Http::response($this->enderecoAtual)]);
    $local = prestadorNoBairro($this->bairro);
    $cidadeToda = Prestador::factory()->create(['cidade_id' => $this->cidade->id, 'atende_cidade_toda' => true]);
    $vizinho = Bairro::factory()->create(['cidade_id' => $this->cidade->id, 'latitude' => -23.55, 'longitude' => -46.63]);
    prestadorNoBairro($vizinho);
    Prestador::factory()->create(['atende_cidade_toda' => true]);

    $response = $this->getJson('/api/prestadores?latitude=-23.55&longitude=-46.63')
        ->assertOk()->assertJsonCount(2, 'data');
    expect(array_column($response->json('data'), 'id'))->toBe([$local->id, $cidadeToda->id]);
    Http::assertSent(fn (Request $request) => $request['lat'] == -23.55
        && $request['lon'] == -46.63 && $request['format'] === 'jsonv2');
});

test('localizacao aceita municipios e nomes de bairro alternativos do geocodificador', function () {
    $endereco = $this->enderecoAtual;
    unset($endereco['address']['city'], $endereco['address']['suburb']);
    $endereco['address']['town'] = 'São Paulo';
    $endereco['address']['neighbourhood'] = 'Sé';
    Http::fake(['geocodificacao.test/*' => Http::response($endereco)]);
    $local = prestadorNoBairro($this->bairro);

    $this->getJson('/api/prestadores?latitude=0&longitude=0')->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $local->id);
});

test('localizacao distingue cidades e bairros homonimos pela uf', function () {
    $estado = Estado::factory()->create(['uf' => 'RJ']);
    $cidade = Cidade::factory()->create(['nome' => 'São Paulo', 'slug' => 'sao-paulo', 'estado_id' => $estado->id]);
    $bairro = Bairro::factory()->create(['nome' => 'Sé', 'slug' => 'se', 'cidade_id' => $cidade->id]);
    $local = prestadorNoBairro($bairro);
    prestadorNoBairro($this->bairro);
    $endereco = $this->enderecoAtual;
    $endereco['address']['ISO3166-2-lvl4'] = 'BR-RJ';
    Http::fake(['geocodificacao.test/*' => Http::response($endereco)]);

    $this->getJson('/api/prestadores?latitude=0&longitude=0')->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $local->id);
});

test('prioriza bairro do endereco sobre subdivisoes menores', function () {
    $subdivisao = Bairro::factory()->create(['nome' => 'Centro', 'slug' => 'centro', 'cidade_id' => $this->cidade->id]);
    prestadorNoBairro($subdivisao);
    $local = prestadorNoBairro($this->bairro);
    $endereco = $this->enderecoAtual;
    $endereco['address'] = ['neighbourhood' => 'Centro', ...$endereco['address']];
    Http::fake(['geocodificacao.test/*' => Http::response($endereco)]);

    $this->getJson('/api/prestadores?latitude=0&longitude=0')->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $local->id);
});

test('rejeita entradas de localizacao invalidas antes de consultar servicos', function (array $filtros, array $erros) {
    $this->getJson('/api/prestadores?'.http_build_query($filtros))
        ->assertUnprocessable()->assertJsonValidationErrors($erros);
    Http::assertNothingSent();
})->with([
    [['cep' => '123'], ['cep']],
    [['cep' => '01001a000'], ['cep']],
    [['cep' => ['01001000']], ['cep']],
    [['latitude' => -23], ['longitude']],
    [['longitude' => -46], ['latitude']],
    [['latitude' => 91, 'longitude' => 0], ['latitude']],
    [['latitude' => -91, 'longitude' => 0], ['latitude']],
    [['latitude' => 0, 'longitude' => 181], ['longitude']],
    [['latitude' => 0, 'longitude' => -181], ['longitude']],
    [['latitude' => 'nan', 'longitude' => 0], ['latitude']],
    [['cep' => '01001000', 'latitude' => 0, 'longitude' => 0], ['cep']],
]);

test('rejeita bairro combinado com cep ou coordenadas', function () {
    foreach ([['cep' => '01001000'], ['latitude' => 0, 'longitude' => 0]] as $filtros) {
        $filtros['bairro_id'] = $this->bairro->id;
        $this->getJson('/api/prestadores?'.http_build_query($filtros))
            ->assertUnprocessable()->assertJsonValidationErrors('bairro_id');
    }
    Http::assertNothingSent();
});

test('rejeita cep inexistente bairro desconhecido ou inativo e cidade nao cadastrada', function (array $endereco) {
    Http::fake(['viacep.com.br/*' => Http::response($endereco)]);
    Prestador::factory()->create(['atende_cidade_toda' => true]);

    $this->getJson('/api/prestadores?cep=01001000')->assertUnprocessable()->assertJsonValidationErrors('cep');
})->with([
    [['erro' => true]],
    [['erro' => 'true']],
    [['ibge' => '3550308', 'bairro' => 'Desconhecido']],
    [['ibge' => '9999999', 'bairro' => 'Sé']],
]);

test('nao amplia a busca quando bairro resolvido esta inativo', function () {
    $this->bairro->update(['ativo' => false]);
    Http::fake([
        'viacep.com.br/*' => Http::response($this->enderecoCep),
        'geocodificacao.test/*' => Http::response($this->enderecoAtual),
    ]);
    $this->getJson('/api/prestadores?cep=01001000')->assertUnprocessable()->assertJsonValidationErrors('cep');
    $this->getJson('/api/prestadores?latitude=0&longitude=0')->assertUnprocessable()->assertJsonValidationErrors('latitude');
});

test('rejeita cidade informada diferente da resolvida', function () {
    $cidade = Cidade::factory()->create();
    Http::fake([
        'viacep.com.br/*' => Http::response($this->enderecoCep),
        'geocodificacao.test/*' => Http::response($this->enderecoAtual),
    ]);
    foreach (['cep=01001000', 'latitude=0&longitude=0'] as $filtros) {
        $this->getJson('/api/prestadores?'.$filtros.'&cidade_id='.$cidade->id)
            ->assertUnprocessable()->assertJsonValidationErrors('cidade_id');
    }
});

test('rejeita localizacao sem bairro identificado ou fora do brasil', function (array $endereco) {
    Http::fake(['geocodificacao.test/*' => Http::response(['address' => $endereco])]);
    $this->getJson('/api/prestadores/top-10?latitude=0&longitude=0')
        ->assertUnprocessable()->assertJsonValidationErrors('latitude');
})->with([
    [['city' => 'São Paulo', 'ISO3166-2-lvl4' => 'BR-SP', 'country_code' => 'br']],
    [['city' => 'São Paulo', 'suburb' => 'Sé', 'ISO3166-2-lvl4' => 'US-SP', 'country_code' => 'us']],
    [['city' => 'São Paulo', 'suburb' => 'Outro', 'ISO3166-2-lvl4' => 'BR-SP', 'country_code' => 'br']],
    [['city' => 'Outra', 'suburb' => 'Sé', 'ISO3166-2-lvl4' => 'BR-SP', 'country_code' => 'br']],
]);

test('falha dos servicos retorna indisponibilidade sem resultados irrestritos', function (string $servico, string $filtros) {
    Http::fake([$servico => Http::response([], 503)]);
    $this->getJson('/api/prestadores?'.$filtros)->assertServiceUnavailable();
})->with([
    ['viacep.com.br/*', 'cep=01001000'],
    ['geocodificacao.test/*', 'latitude=0&longitude=0'],
]);

test('timeout dos servicos retorna indisponibilidade', function (string $filtros) {
    Http::fake(fn () => Http::failedConnection());
    $this->getJson('/api/prestadores?'.$filtros)->assertServiceUnavailable();
})->with(['cep=01001000', 'latitude=0&longitude=0']);

test('respostas malformadas dos servicos nao causam erro interno', function (string $filtros) {
    Http::fake(fn () => Http::response('resposta invalida'));
    $this->getJson('/api/prestadores?'.$filtros)->assertServiceUnavailable();
})->with(['cep=01001000', 'latitude=0&longitude=0']);

test('localizacao sem geocodificador configurado retorna indisponibilidade', function () {
    config(['services.geocodificacao.reverse_url' => null]);
    $this->getJson('/api/prestadores?latitude=0&longitude=0')->assertServiceUnavailable();
    Http::assertNothingSent();
});

test('geocodificador sem cobertura retorna erro de localizacao', function (array $resposta, int $status) {
    Http::fake(['geocodificacao.test/*' => Http::response($resposta, $status)]);
    $this->getJson('/api/prestadores?latitude=0&longitude=0')
        ->assertUnprocessable()->assertJsonValidationErrors('latitude');
})->with([
    [['error' => 'Unable to geocode'], 200],
    [['error' => 'Unable to geocode'], 404],
]);

test('top dez exige coordenadas e rejeita paginacao e outros modos de localizacao', function (array $filtros, array $erros) {
    $this->getJson('/api/prestadores/top-10?'.http_build_query($filtros))
        ->assertUnprocessable()->assertJsonValidationErrors($erros);
    Http::assertNothingSent();
})->with([
    [[], ['latitude', 'longitude']],
    [['cep' => '01001000'], ['latitude', 'longitude', 'cep']],
    [['latitude' => 0, 'longitude' => 0, 'page' => 2], ['page']],
]);

test('top dez ordena por media quantidade de avaliacoes e id e limita ao bairro', function () {
    Http::fake(['geocodificacao.test/*' => Http::response($this->enderecoAtual)]);
    $autor = Usuario::factory()->create();
    prestadorNoBairro($this->bairro);
    $notaQuatro = prestadorNoBairro($this->bairro);
    Avaliacao::query()->create(['prestador_id' => $notaQuatro->id, 'usuario_id' => $autor->id, 'nota' => 4]);
    $empatados = collect(range(1, 11))->map(function () use ($autor) {
        $prestador = prestadorNoBairro($this->bairro);
        Avaliacao::query()->create(['prestador_id' => $prestador->id, 'usuario_id' => $autor->id, 'nota' => 5]);

        return $prestador;
    });
    $maisAvaliado = Prestador::factory()->create(['cidade_id' => $this->cidade->id, 'atende_cidade_toda' => true]);
    foreach (range(1, 2) as $numero) {
        Avaliacao::query()->create(['prestador_id' => $maisAvaliado->id, 'usuario_id' => $autor->id, 'nota' => 5]);
    }
    $foraDoBairro = Prestador::factory()->create(['cidade_id' => $this->cidade->id]);
    Avaliacao::query()->create(['prestador_id' => $foraDoBairro->id, 'usuario_id' => $autor->id, 'nota' => 5]);
    $outraCidade = Prestador::factory()->create(['atende_cidade_toda' => true]);
    Avaliacao::query()->create(['prestador_id' => $outraCidade->id, 'usuario_id' => $autor->id, 'nota' => 5]);

    $response = $this->getJson('/api/prestadores/top-10?latitude=-23.55&longitude=-46.63')
        ->assertOk()->assertJsonCount(10)->assertJsonPath('0.id', $maisAvaliado->id)
        ->assertJsonPath('0.nota_media', 5)->assertJsonPath('0.qtd_avaliacoes', 2)
        ->assertJsonMissingPath('0.email')->assertJsonMissingPath('0.latitude');
    expect(array_column($response->json(), 'id'))->toBe([$maisAvaliado->id, ...$empatados->take(9)->pluck('id')]);
});

test('top dez combina filtros e retorna menos de dez ou vazio sem completar com outros bairros', function () {
    Http::fake(['geocodificacao.test/*' => Http::response($this->enderecoAtual)]);
    $especialidade = Especialidade::factory()->create(['nome' => 'Eletricista']);
    $local = prestadorNoBairro($this->bairro);
    $local->especialidades()->attach($especialidade);
    prestadorNoBairro($this->bairro);

    $this->getJson('/api/prestadores/top-10?latitude=0&longitude=0&especialidade_id='.$especialidade->id.'&q=eletricista')
        ->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $local->id);
    $this->getJson('/api/prestadores/top-10?latitude=0&longitude=0&q=inexistente')
        ->assertOk()->assertJsonCount(0);
});

test('top dez usa media real e coloca prestadores sem avaliacoes ao final', function () {
    Http::fake(['geocodificacao.test/*' => Http::response($this->enderecoAtual)]);
    $semAvaliacao = prestadorNoBairro($this->bairro);
    $mediaTres = prestadorNoBairro($this->bairro);
    $mediaQuatro = prestadorNoBairro($this->bairro);
    $autor = Usuario::factory()->create();
    foreach ([5, 1] as $nota) {
        Avaliacao::query()->create(['prestador_id' => $mediaTres->id, 'usuario_id' => $autor->id, 'nota' => $nota]);
    }
    Avaliacao::query()->create(['prestador_id' => $mediaQuatro->id, 'usuario_id' => $autor->id, 'nota' => 4]);

    $response = $this->getJson('/api/prestadores/top-10?latitude=0&longitude=0')->assertOk()->assertJsonCount(3);
    expect(array_column($response->json(), 'id'))->toBe([$mediaQuatro->id, $mediaTres->id, $semAvaliacao->id]);
});
