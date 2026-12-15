<?php

use App\Models\Localizacao\Bairro;
use App\Models\Localizacao\Cidade;
use App\Models\Prestador\Especialidade;
use App\Models\Prestador\Prestador;
use App\Models\Usuario\Usuario;

beforeEach(function () {
    $this->cliente = Usuario::factory()->create();
    $this->cidade = Cidade::factory()->create();
    $this->bairro = Bairro::factory()->create(['cidade_id' => $this->cidade->id]);
    $this->especialidade = Especialidade::factory()->create();
    $this->cadastroPrestador = [
        'descricao' => 'Instalações elétricas residenciais.',
        'instagram' => '@profissional',
        'cidade_id' => $this->cidade->id,
        'atende_cidade_toda' => false,
        'especialidades' => [$this->especialidade->id => ['Instalações', 'Manutenção']],
        'bairros' => [$this->bairro->id],
    ];
});

test('conversao em prestador exige autenticacao', function () {
    $this->postJson('/api/prestadores', $this->cadastroPrestador)->assertUnauthorized();

    $this->assertDatabaseCount('prestadores', 0);
});

test('cliente torna-se prestador preservando a conta e recebe um perfil publico', function () {
    $contaOriginal = $this->cliente->getAttributes();
    $response = $this->actingAs($this->cliente)->postJson('/api/prestadores', $this->cadastroPrestador)
        ->assertCreated()->assertJsonPath('nome', $this->cliente->nome)
        ->assertJsonPath('cidade.id', $this->cidade->id)
        ->assertJsonPath('especialidades.0.id', $this->especialidade->id)
        ->assertJsonPath('bairros.0.id', $this->bairro->id)
        ->assertJsonPath('nota_media', 0)->assertJsonPath('qtd_avaliacoes', 0)
        ->assertJsonMissingPath('email')->assertJsonMissingPath('contato')
        ->assertJsonMissingPath('password')->assertJsonMissingPath('path_foto');

    $this->cliente->refresh();
    foreach (['id', 'uuid', 'nome', 'email', 'password', 'contato', 'path_foto', 'created_at'] as $campo) {
        expect($this->cliente->getRawOriginal($campo))->toBe($contaOriginal[$campo]);
    }
    expect($this->cliente->is_prestador)->toBeTrue();
    $this->assertDatabaseCount('usuarios', 1);
    $this->assertDatabaseCount('prestadores', 1);
    $this->assertDatabaseHas('prestadores', [
        'id' => $response->json('id'), 'usuario_id' => $this->cliente->id,
        'descricao' => $this->cadastroPrestador['descricao'],
    ]);
    $prestador = Prestador::query()->findOrFail($response->json('id'));
    expect(json_decode($prestador->especialidades->first()->pivot->subcategorias, true))
        ->toBe(['Instalações', 'Manutenção']);
    $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('is_prestador', true);
});

test('cliente pode atender a cidade inteira sem bairro nem coordenadas', function () {
    $this->cadastroPrestador['atende_cidade_toda'] = true;
    $this->cadastroPrestador['especialidades'] = [$this->especialidade->id => []];
    unset($this->cadastroPrestador['bairros'], $this->cadastroPrestador['instagram']);

    $response = $this->actingAs($this->cliente)->postJson('/api/prestadores', $this->cadastroPrestador)
        ->assertCreated()->assertJsonPath('atende_cidade_toda', true)->assertJsonPath('bairros', []);

    $this->assertDatabaseHas('prestadores', [
        'id' => $response->json('id'), 'latitude' => null, 'longitude' => null, 'instagram' => null,
    ]);
    $this->assertDatabaseCount('prestador_bairros', 0);
});

test('coordenadas opcionais sao salvas inclusive zero e limites validos', function (float $latitude, float $longitude) {
    $this->cadastroPrestador['latitude'] = $latitude;
    $this->cadastroPrestador['longitude'] = $longitude;

    $response = $this->actingAs($this->cliente)->postJson('/api/prestadores', $this->cadastroPrestador)->assertCreated();
    $prestador = Prestador::query()->findOrFail($response->json('id'));
    expect($prestador->latitude)->toBe($latitude)->and($prestador->longitude)->toBe($longitude);
})->with([[0.0, 0.0], [90.0, 180.0], [-90.0, -180.0]]);

test('nova tentativa de conversao nao duplica perfil ou especialidades', function () {
    $this->actingAs($this->cliente)->postJson('/api/prestadores', $this->cadastroPrestador)->assertCreated();
    $this->postJson('/api/prestadores', $this->cadastroPrestador)->assertConflict();

    $this->assertDatabaseCount('prestadores', 1);
    $this->assertDatabaseCount('prestador_especialidades', 1);
    $this->assertDatabaseCount('prestador_bairros', 1);
});

test('flag de prestador ou perfil ja existente impede criar outro perfil', function (bool $possuiPerfil) {
    if ($possuiPerfil) {
        Prestador::factory()->create(['usuario_id' => $this->cliente->id]);
    } else {
        $this->cliente->update(['is_prestador' => true]);
    }
    $quantidadeOriginal = Prestador::query()->count();

    $this->actingAs($this->cliente)->postJson('/api/prestadores', $this->cadastroPrestador)->assertConflict();

    $this->assertDatabaseCount('prestadores', $quantidadeOriginal);
})->with([true, false]);

test('nao permite escolher usuario nem flag de permissao no corpo da conversao', function (string $campo) {
    $outroCliente = Usuario::factory()->create();
    $this->cadastroPrestador[$campo] = $outroCliente->id;

    $this->actingAs($this->cliente)->postJson('/api/prestadores', $this->cadastroPrestador)
        ->assertUnprocessable()->assertJsonValidationErrors($campo);

    expect($this->cliente->refresh()->is_prestador)->toBeFalse()
        ->and($outroCliente->refresh()->is_prestador)->toBeFalse();
    $this->assertDatabaseCount('prestadores', 0);
})->with(['usuario_id', 'is_prestador']);

test('conversao rejeita bairro inativo ou pertencente a outra cidade', function (bool $inativo) {
    $bairro = Bairro::factory()->create();
    if ($inativo) {
        $bairro->update(['cidade_id' => $this->cidade->id, 'ativo' => false]);
    }
    $this->cadastroPrestador['bairros'] = [$bairro->id];

    $this->actingAs($this->cliente)->postJson('/api/prestadores', $this->cadastroPrestador)
        ->assertUnprocessable()->assertJsonValidationErrors('bairros.0');

    $this->assertDatabaseCount('prestadores', 0);
    expect($this->cliente->refresh()->is_prestador)->toBeFalse();
})->with([true, false]);

test('conversao exige ao menos um bairro quando nao atende a cidade toda', function () {
    unset($this->cadastroPrestador['bairros']);
    $this->actingAs($this->cliente)->postJson('/api/prestadores', $this->cadastroPrestador)
        ->assertUnprocessable()->assertJsonValidationErrors('bairros');
    $this->assertDatabaseCount('prestadores', 0);
});

test('conversao rejeita especialidades inexistentes e chaves invalidas sem alterar a conta', function (array $especialidades) {
    $this->cadastroPrestador['especialidades'] = $especialidades;
    $this->actingAs($this->cliente)->postJson('/api/prestadores', $this->cadastroPrestador)
        ->assertUnprocessable()->assertJsonValidationErrors('especialidades');

    $this->assertDatabaseCount('prestadores', 0);
    $this->assertDatabaseCount('prestador_especialidades', 0);
    expect($this->cliente->refresh()->is_prestador)->toBeFalse();
})->with([
    'vazio' => [[]],
    'inexistente' => [[999999 => []]],
    'nome como chave' => [['Eletricista' => []]],
    'indice zero de lista json' => [[[]]],
    'identificador grande demais' => [['999999999999999999999999999' => []]],
]);

test('conversao valida subcategorias e dados obrigatorios', function (string $campo, mixed $valor, string $erro) {
    $this->cadastroPrestador[$campo] = $valor;
    $this->actingAs($this->cliente)->postJson('/api/prestadores', $this->cadastroPrestador)
        ->assertUnprocessable()->assertJsonValidationErrors($erro);
    $this->assertDatabaseCount('prestadores', 0);
})->with([
    ['descricao', '', 'descricao'],
    ['cidade_id', 999999, 'cidade_id'],
    ['atende_cidade_toda', 'invalido', 'atende_cidade_toda'],
    ['especialidades', [1 => 'Instalações'], 'especialidades.1'],
    ['especialidades', [1 => [false]], 'especialidades.1.0'],
]);

test('conversao rejeita coordenadas invalidas ou incompletas', function (array $coordenadas, string $erro) {
    $payload = array_replace($this->cadastroPrestador, $coordenadas);
    $this->actingAs($this->cliente)->postJson('/api/prestadores', $payload)
        ->assertUnprocessable()->assertJsonValidationErrors($erro);
    expect($this->cliente->refresh()->is_prestador)->toBeFalse();
    $this->assertDatabaseCount('prestadores', 0);
})->with([
    [['latitude' => 0], 'longitude'],
    [['longitude' => 0], 'latitude'],
    [['latitude' => 91, 'longitude' => 0], 'latitude'],
    [['latitude' => -91, 'longitude' => 0], 'latitude'],
    [['latitude' => 0, 'longitude' => 181], 'longitude'],
    [['latitude' => 0, 'longitude' => -181], 'longitude'],
]);

test('falha na criacao desfaz o perfil e mantem o usuario como cliente', function () {
    Prestador::created(function () {
        throw new RuntimeException('Falha simulada ao criar perfil.');
    });

    $this->actingAs($this->cliente)->postJson('/api/prestadores', $this->cadastroPrestador)->assertStatus(500);

    $this->assertDatabaseCount('prestadores', 0);
    $this->assertDatabaseCount('prestador_especialidades', 0);
    $this->assertDatabaseCount('prestador_bairros', 0);
    expect($this->cliente->refresh()->is_prestador)->toBeFalse();
});
