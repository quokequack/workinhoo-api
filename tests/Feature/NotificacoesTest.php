<?php

use App\Models\Notificacao;
use App\Models\Orcamento\Acordo;
use App\Models\Orcamento\PrestadorOrcamento;
use App\Models\Prestador\Prestador;
use App\Models\Usuario\Usuario;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    $this->cliente = Usuario::factory()->create();
    $this->profissional = Prestador::factory()->create();
    $this->solicitacao = PrestadorOrcamento::factory()->create([
        'solicitante_id' => $this->cliente->id, 'prestador_id' => $this->profissional->id,
        'valor' => null, 'aceito' => null,
    ]);
});

test('notificacoes sao privadas e leitura nao altera registros de terceiros', function () {
    $this->getJson('/api/notificacoes')->assertUnauthorized();
    $id = Notificacao::query()->sole()->id;
    $this->actingAs($this->cliente)->getJson('/api/notificacoes')->assertOk()->assertExactJson([]);
    $this->putJson('/api/notificacoes/lidas', ['ids' => [$id]])->assertUnprocessable();
    $this->actingAs($this->profissional->usuario)->getJson('/api/notificacoes')
        ->assertOk()->assertJsonCount(1)->assertJsonPath('0.tipo', 'nova-solicitacao')->assertJsonPath('0.lida', false);
    $this->putJson('/api/notificacoes/lidas', ['ids' => [$id]])->assertOk()->assertJsonPath('0.lida', true);
});

test('eventos do fluxo geram notificacoes sem duplicar em repeticoes idempotentes', function () {
    $id = $this->solicitacao->id;
    $this->actingAs($this->profissional->usuario)->postJson('/api/orcamentos/nova-resposta', ['solicitacao_id' => $id, 'valor' => 150])->assertOk();
    $this->actingAs($this->cliente)->postJson('/api/orcamentos/aceitar/'.$id)->assertOk();
    $this->postJson('/api/orcamentos/aceitar/'.$id)->assertOk();
    $this->actingAs($this->profissional->usuario)->postJson('/api/orcamentos/finalizar/'.$id)->assertOk();
    $this->postJson('/api/orcamentos/finalizar/'.$id)->assertOk();
    expect(Notificacao::query()->where('tipo', 'orcamento-recebido')->count())->toBe(1);
    expect(Notificacao::query()->where('tipo', 'orcamento-aceito')->count())->toBe(1);
    expect(Notificacao::query()->where('tipo', 'servico-concluido')->count())->toBe(2);
    expect(Notificacao::query()->where('tipo', 'avaliar')->count())->toBe(2);
    $this->postJson('/api/avaliacoes', ['solicitacao_id' => $id, 'nota' => 5])->assertOk();
    $this->actingAs($this->cliente)->getJson('/api/notificacoes')->assertOk()->assertJsonFragment(['tipo' => 'avaliacao-recebida']);
    expect(Acordo::query()->count())->toBe(1);
});

test('requisicoes de navegador sem sessao recebem 401 em vez de erro de rota login', function () {
    $this->get('/api/orcamentos')->assertUnauthorized();
    $this->get('/api/notificacoes')->assertUnauthorized();
});
