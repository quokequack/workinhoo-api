<?php

use App\Models\Avaliacao\Avaliacao;
use App\Models\Localizacao\Bairro;
use App\Models\Localizacao\Cidade;
use App\Models\Orcamento\Acordo;
use App\Models\Orcamento\PrestadorOrcamento;
use App\Models\Prestador\CategoriaServico;
use App\Models\Prestador\Especialidade;
use App\Models\Prestador\Prestador;
use App\Models\Usuario\Usuario;

function avaliarParaDestaque(Prestador $prestador, array $notas): void
{
    $cliente = Usuario::factory()->create();
    foreach ($notas as $nota) {
        Avaliacao::query()->create(['prestador_id' => $prestador->id, 'usuario_id' => $cliente->id, 'nota' => $nota]);
    }
}

function criarServicoParaDestaque(Prestador $prestador, bool $finalizado): void
{
    $especialidade = Especialidade::factory()->create();
    $prestador->especialidades()->attach($especialidade);
    $orcamento = PrestadorOrcamento::query()->create([
        'prestador_id' => $prestador->id,
        'solicitante_id' => Usuario::factory()->create()->id,
        'especialidade_prestador_id' => $especialidade->id,
        'descricao' => 'Serviço para teste de destaque',
        'aceito' => true,
    ]);
    Acordo::query()->create(['orcamento_id' => $orcamento->id, 'finalizado' => $finalizado]);
}

test('destaques publicos consideram media servicos concluidos quantidade de avaliacoes e id', function () {
    $semHistorico = Prestador::factory()->create();
    $comServico = Prestador::factory()->create();
    criarServicoParaDestaque($comServico, true);
    $mediaQuatro = Prestador::factory()->create();
    avaliarParaDestaque($mediaQuatro, [5, 3]);
    $primeiroEmpatado = Prestador::factory()->create();
    avaliarParaDestaque($primeiroEmpatado, [5]);
    $segundoEmpatado = Prestador::factory()->create();
    avaliarParaDestaque($segundoEmpatado, [5]);
    $maisAvaliado = Prestador::factory()->create();
    avaliarParaDestaque($maisAvaliado, [5, 5]);
    criarServicoParaDestaque($maisAvaliado, false);
    $maisServicos = Prestador::factory()->create();
    avaliarParaDestaque($maisServicos, [5]);
    criarServicoParaDestaque($maisServicos, true);
    criarServicoParaDestaque($maisServicos, true);
    criarServicoParaDestaque($semHistorico, false);

    $response = $this->getJson('/api/prestadores/destaques')->assertOk()->assertJsonCount(6)
        ->assertJsonPath('0.id', $maisServicos->id)
        ->assertJsonPath('0.qtd_servicos_concluidos', 2)
        ->assertJsonPath('0.nota_media', 5)
        ->assertJsonPath('1.qtd_servicos_concluidos', 0)
        ->assertJsonMissingPath('0.email')->assertJsonMissingPath('0.contato')
        ->assertJsonMissingPath('0.usuario')->assertJsonMissingPath('0.latitude');

    expect(array_column($response->json(), 'id'))->toBe([
        $maisServicos->id, $maisAvaliado->id, $primeiroEmpatado->id,
        $segundoEmpatado->id, $mediaQuatro->id, $comServico->id,
    ]);
});

test('destaques nao misturam servicos entre prestadores e limitam a dez', function () {
    $prestadores = Prestador::factory()->count(12)->create();
    foreach ($prestadores as $prestador) {
        avaliarParaDestaque($prestador, [5]);
    }
    criarServicoParaDestaque($prestadores->last(), true);

    $response = $this->getJson('/api/prestadores/destaques')->assertOk()->assertJsonCount(10);
    expect(array_column($response->json(), 'id'))->toBe([
        $prestadores->last()->id, ...$prestadores->take(9)->pluck('id'),
    ]);
});

test('destaques combinam categoria especialidade e area atendida', function () {
    $categoria = CategoriaServico::factory()->create();
    $especialidade = Especialidade::factory()->create(['categoria_id' => $categoria->id, 'nome' => 'Eletricista de teste']);
    $cidade = Cidade::factory()->create();
    $bairro = Bairro::factory()->create(['cidade_id' => $cidade->id]);
    $local = Prestador::factory()->create(['cidade_id' => $cidade->id]);
    $local->bairros()->attach($bairro);
    $local->especialidades()->attach($especialidade);
    avaliarParaDestaque($local, [4]);
    $cidadeToda = Prestador::factory()->create(['cidade_id' => $cidade->id, 'atende_cidade_toda' => true]);
    $cidadeToda->especialidades()->attach($especialidade);
    avaliarParaDestaque($cidadeToda, [5]);
    $foraDaArea = Prestador::factory()->create(['cidade_id' => $cidade->id]);
    $foraDaArea->especialidades()->attach($especialidade);
    avaliarParaDestaque($foraDaArea, [5]);
    $outroServico = Prestador::factory()->create(['cidade_id' => $cidade->id, 'atende_cidade_toda' => true]);
    avaliarParaDestaque($outroServico, [5]);

    $response = $this->getJson('/api/prestadores/destaques?'.http_build_query([
        'categoria_id' => $categoria->id, 'especialidade_id' => $especialidade->id,
        'bairro_id' => $bairro->id, 'q' => 'eletricista',
    ]))->assertOk()->assertJsonCount(2);
    expect(array_column($response->json(), 'id'))->toBe([$cidadeToda->id, $local->id]);
});

test('destaques vazios e filtros sem correspondencia nao retornam dados ficticios', function () {
    Prestador::factory()->create();
    $this->getJson('/api/prestadores/destaques')->assertOk()->assertExactJson([]);
    $prestador = Prestador::factory()->create();
    avaliarParaDestaque($prestador, [5]);
    $this->getJson('/api/prestadores/destaques?q=inexistente')->assertOk()->assertExactJson([]);
});

test('destaques rejeitam filtros invalidos e paginacao', function (array $filtros, string $campo) {
    $this->getJson('/api/prestadores/destaques?'.http_build_query($filtros))
        ->assertUnprocessable()->assertJsonValidationErrors($campo);
})->with([
    [['page' => 2], 'page'],
    [['categoria_id' => 999999], 'categoria_id'],
    [['categoria_id' => 'invalida'], 'categoria_id'],
    [['latitude' => -23], 'longitude'],
]);

test('busca comum filtra por categoria sem duplicar prestadores com varias especialidades', function () {
    $categoria = CategoriaServico::factory()->create();
    $especialidades = Especialidade::factory()->count(2)->create(['categoria_id' => $categoria->id]);
    $prestador = Prestador::factory()->create();
    $prestador->especialidades()->attach($especialidades->pluck('id'));
    Prestador::factory()->create();

    $this->getJson('/api/prestadores?categoria_id='.$categoria->id)->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $prestador->id)
        ->assertJsonPath('data.0.qtd_servicos_concluidos', 0);
    $this->getJson('/api/especialidades?categoria_id='.$categoria->id)->assertOk()->assertJsonCount(2);
    $this->getJson('/api/especialidades?categoria_id=invalida')
        ->assertUnprocessable()->assertJsonValidationErrors('categoria_id');
});

test('servicos concluidos contam solicitacoes distintas apesar de acordos duplicados legados', function () {
    $prestador = Prestador::factory()->create();
    criarServicoParaDestaque($prestador, true);
    $orcamento = PrestadorOrcamento::query()->where('prestador_id', $prestador->id)->firstOrFail();
    Acordo::query()->create(['orcamento_id' => $orcamento->id, 'finalizado' => true]);

    $this->getJson('/api/prestadores/destaques')->assertOk()->assertJsonCount(1)
        ->assertJsonPath('0.qtd_servicos_concluidos', 1);
});

test('especialidade deve pertencer a categoria quando os dois filtros sao enviados', function () {
    $categoria = CategoriaServico::factory()->create();
    $outraCategoria = CategoriaServico::factory()->create();
    $especialidade = Especialidade::factory()->create(['categoria_id' => $outraCategoria->id]);
    $filtros = http_build_query(['categoria_id' => $categoria->id, 'especialidade_id' => $especialidade->id]);

    foreach (['/api/prestadores?', '/api/prestadores/destaques?', '/api/prestadores/top-10?latitude=0&longitude=0&'] as $rota) {
        $this->getJson($rota.$filtros)->assertUnprocessable()->assertJsonValidationErrors('especialidade_id');
    }
});
