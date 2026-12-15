<?php

use App\Models\Orcamento\Acordo;
use App\Models\Orcamento\PrestadorOrcamento;
use App\Models\Prestador\Especialidade;
use App\Models\Prestador\Prestador;
use App\Models\Usuario\Usuario;

beforeEach(function () {
    $this->cliente = Usuario::factory()->create();
    $this->prestador = Prestador::factory()->create();
    $this->especialidade = Especialidade::factory()->create(['nome' => 'Eletricista']);
    $this->prestador->especialidades()->attach($this->especialidade);
});

function criaSolicitacaoDoCliente(Usuario $cliente, Prestador $prestador, Especialidade $especialidade, array $dados = []): PrestadorOrcamento
{
    return PrestadorOrcamento::query()->create([
        'solicitante_id' => $cliente->id,
        'prestador_id' => $prestador->id,
        'especialidade_prestador_id' => $especialidade->id,
        'descricao' => 'Trocar tomadas da sala',
        ...$dados,
    ]);
}

test('minhas solicitacoes exige autenticacao', function () {
    $this->getJson('/api/orcamentos/minhas-solicitacoes')->assertUnauthorized();
});

test('lista somente solicitacoes do cliente com informacoes necessarias e sem dados privados do prestador', function () {
    $solicitacao = criaSolicitacaoDoCliente($this->cliente, $this->prestador, $this->especialidade);
    $outroCliente = Usuario::factory()->create();
    criaSolicitacaoDoCliente($outroCliente, $this->prestador, $this->especialidade, ['descricao' => 'Pedido privado de outro cliente']);

    $this->actingAs($this->cliente)->getJson('/api/orcamentos/minhas-solicitacoes')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $solicitacao->id)
        ->assertJsonPath('data.0.descricao', 'Trocar tomadas da sala')
        ->assertJsonPath('data.0.prestador.id', $this->prestador->id)
        ->assertJsonPath('data.0.prestador.uuid', $this->prestador->uuid)
        ->assertJsonPath('data.0.prestador.nome', $this->prestador->usuario->nome)
        ->assertJsonPath('data.0.prestador.foto_url', route('prestadores.foto', $this->prestador->id))
        ->assertJsonPath('data.0.especialidade.id', $this->especialidade->id)
        ->assertJsonPath('data.0.especialidade.nome', 'Eletricista')
        ->assertJsonPath('data.0.status', 'aguardando_resposta')
        ->assertJsonPath('data.0.status_rotulo', 'Aguardando resposta')
        ->assertJsonPath('data.0.acordo', null)
        ->assertJsonMissingPath('data.0.solicitante_id')
        ->assertJsonMissingPath('data.0.prestador.usuario')
        ->assertJsonMissingPath('data.0.prestador.email')
        ->assertJsonMissingPath('data.0.prestador.contato')
        ->assertJsonMissingPath('data.0.prestador.password')
        ->assertJsonMissingPath('data.0.prestador.path_foto')
        ->assertJsonMissing(['descricao' => 'Pedido privado de outro cliente']);
});

test('nao permite escolher outro usuario para listar solicitacoes', function (string $campo) {
    $outroCliente = Usuario::factory()->create();
    criaSolicitacaoDoCliente($outroCliente, $this->prestador, $this->especialidade);

    $this->actingAs($this->cliente)->getJson('/api/orcamentos/minhas-solicitacoes?'.$campo.'='.$outroCliente->id)
        ->assertUnprocessable()->assertJsonValidationErrors($campo);
})->with(['usuario_id', 'solicitante_id', 'idUsuario']);

test('parametros nao suportados nao mudam o usuario dono das solicitacoes', function () {
    $outroCliente = Usuario::factory()->create();
    criaSolicitacaoDoCliente($outroCliente, $this->prestador, $this->especialidade);

    $this->actingAs($this->cliente)->getJson('/api/orcamentos/minhas-solicitacoes?user_id='.$outroCliente->id)
        ->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.total', 0);
});

test('classifica e filtra solicitacoes por status sem misturar estados', function (string $status, array $dados, bool $concluida, string $rotulo) {
    $esperada = criaSolicitacaoDoCliente($this->cliente, $this->prestador, $this->especialidade, $dados);
    if ($concluida) {
        Acordo::query()->create(['orcamento_id' => $esperada->id, 'finalizado' => true]);
    }

    $outrosEstados = [
        'aguardando_resposta' => [],
        'respondida' => ['valor' => 200, 'observacao_prestador' => 'Tenho disponibilidade'],
        'aceita' => ['aceito' => true, 'valor' => 300],
        'recusada' => ['aceito' => false, 'valor' => 400],
        'concluida' => ['aceito' => true, 'valor' => 500],
    ];
    unset($outrosEstados[$status]);
    foreach ($outrosEstados as $outroStatus => $outrosDados) {
        $outra = criaSolicitacaoDoCliente($this->cliente, $this->prestador, $this->especialidade, $outrosDados);
        if ($outroStatus === 'concluida') {
            Acordo::query()->create(['orcamento_id' => $outra->id, 'finalizado' => true]);
        }
    }

    $this->actingAs($this->cliente)->getJson('/api/orcamentos/minhas-solicitacoes?status='.$status)
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $esperada->id)
        ->assertJsonPath('data.0.status', $status)->assertJsonPath('data.0.status_rotulo', $rotulo);
})->with([
    ['aguardando_resposta', [], false, 'Aguardando resposta'],
    ['respondida', ['valor' => 0], false, 'Orçamento recebido'],
    ['respondida', ['observacao_prestador' => 'Preciso visitar o local'], false, 'Orçamento recebido'],
    ['aceita', ['aceito' => true], false, 'Orçamento aceito'],
    ['recusada', ['aceito' => false], false, 'Orçamento recusado'],
    ['concluida', ['aceito' => true], true, 'Serviço concluído'],
]);

test('servico concluido tem prioridade sobre o estado anterior do orcamento', function () {
    $solicitacao = criaSolicitacaoDoCliente($this->cliente, $this->prestador, $this->especialidade, ['aceito' => false]);
    $acordo = Acordo::query()->create(['orcamento_id' => $solicitacao->id, 'finalizado' => true]);

    $this->actingAs($this->cliente)->getJson('/api/orcamentos/minhas-solicitacoes?status=concluida')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.status', 'concluida')
        ->assertJsonPath('data.0.acordo', ['id' => $acordo->id, 'finalizado' => true]);
    $this->getJson('/api/orcamentos/minhas-solicitacoes?status=recusada')
        ->assertOk()->assertJsonCount(0, 'data');
});

test('acordo em andamento nao e classificado como servico concluido', function () {
    $solicitacao = criaSolicitacaoDoCliente($this->cliente, $this->prestador, $this->especialidade, ['aceito' => true, 'valor' => 125.50]);
    $acordo = Acordo::query()->create(['orcamento_id' => $solicitacao->id, 'finalizado' => false]);

    $this->actingAs($this->cliente)->getJson('/api/orcamentos/minhas-solicitacoes?status=aceita')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.status', 'aceita')
        ->assertJsonPath('data.0.valor', '125.50')
        ->assertJsonPath('data.0.acordo', ['id' => $acordo->id, 'finalizado' => false]);
    $this->getJson('/api/orcamentos/minhas-solicitacoes?status=concluida')
        ->assertOk()->assertJsonCount(0, 'data');
});

test('acordos legados duplicados preservam status concluido mesmo com acordo posterior em andamento', function () {
    $solicitacao = criaSolicitacaoDoCliente($this->cliente, $this->prestador, $this->especialidade, ['aceito' => true]);
    $concluido = Acordo::query()->create(['orcamento_id' => $solicitacao->id, 'finalizado' => true]);
    Acordo::query()->create(['orcamento_id' => $solicitacao->id, 'finalizado' => false]);

    $this->actingAs($this->cliente)->getJson('/api/orcamentos/minhas-solicitacoes?status=concluida')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.status', 'concluida')
        ->assertJsonPath('data.0.acordo', ['id' => $concluido->id, 'finalizado' => true]);
    $this->getJson('/api/orcamentos/minhas-solicitacoes?status=aceita')
        ->assertOk()->assertJsonCount(0, 'data');
});

test('pagina doze solicitacoes por vez na ordem das mais recentes com desempate por id', function () {
    $solicitacoes = collect(range(1, 13))->map(function () {
        $solicitacao = criaSolicitacaoDoCliente($this->cliente, $this->prestador, $this->especialidade);
        $solicitacao->forceFill(['created_at' => '2026-01-01 10:00:00'])->save();

        return $solicitacao;
    });
    $maisRecente = $solicitacoes->first();
    $maisRecente->forceFill(['created_at' => '2026-01-02 10:00:00'])->save();
    $ordem = [$maisRecente->id, ...$solicitacoes->slice(1)->reverse()->pluck('id')];

    $primeira = $this->actingAs($this->cliente)->getJson('/api/orcamentos/minhas-solicitacoes?status=aguardando_resposta')
        ->assertOk()->assertJsonCount(12, 'data')->assertJsonPath('meta.total', 13)->assertJsonPath('meta.per_page', 12);
    $segunda = $this->getJson('/api/orcamentos/minhas-solicitacoes?status=aguardando_resposta&page=2')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.current_page', 2);

    expect([...array_column($primeira->json('data'), 'id'), ...array_column($segunda->json('data'), 'id')])->toBe($ordem);
    expect($primeira->json('links.next'))->toContain('status=aguardando_resposta');
});

test('cliente sem solicitacoes recebe pagina vazia', function () {
    $this->actingAs($this->cliente)->getJson('/api/orcamentos/minhas-solicitacoes')
        ->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.total', 0);
});

test('rejeita filtros e paginacao invalidos', function (array $filtros, array $erros) {
    $this->actingAs($this->cliente)->getJson('/api/orcamentos/minhas-solicitacoes?'.http_build_query($filtros))
        ->assertUnprocessable()->assertJsonValidationErrors($erros);
})->with([
    [['status' => 'qualquer'], ['status']],
    [['status' => ['aceita']], ['status']],
    [['page' => 0], ['page']],
    [['page' => -1], ['page']],
    [['page' => 'abc'], ['page']],
]);
