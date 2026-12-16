<?php

use App\Models\Orcamento\PrestadorOrcamento;
use App\Models\Orcamento\Recibo;
use App\Models\Prestador\Especialidade;
use App\Models\Prestador\Prestador;
use App\Models\Usuario\Usuario;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    $this->cliente = Usuario::factory()->create();
    $this->prof = Prestador::factory()->create();
    $this->esp = Especialidade::factory()->create();
    $this->prof->especialidades()->attach($this->esp);
});

function criarPedidoIntegrado($test): int
{
    return $test->actingAs($test->cliente)->postJson('/api/orcamentos/nova-solicitacao', [
        'prestador_id' => $test->prof->id, 'especialidade' => $test->esp->nome, 'descricao' => 'Reparar quadro', 'cidade' => 'Maceió', 'bairro' => 'Centro', 'horarios' => ['Manhã'],
    ])->assertOk()->assertJsonPath('status', 'aguardando')->assertJsonPath('prestador.contato', '')->json('id');
}

test('contratacao real preserva dados papeis estados recibos e avaliacoes mutuas', function () {
    $id = criarPedidoIntegrado($this);
    $this->getJson('/api/orcamentos')->assertOk()->assertJsonCount(1);
    $this->actingAs($this->prof->usuario)->getJson('/api/orcamentos?papel=prestador')->assertOk()->assertJsonPath('0.id', $id);
    $this->getJson('/api/orcamentos')->assertOk()->assertJsonCount(1)->assertJsonPath('0.papel', 'prestador');
    $this->postJson('/api/orcamentos/nova-resposta', ['solicitacao_id' => $id, 'valor' => 180, 'observacao' => 'Amanhã'])->assertOk()->assertJsonPath('resposta.observacao', 'Amanhã');
    $this->actingAs($this->cliente)->postJson('/api/orcamentos/aceitar/'.$id)->assertOk()->assertJsonPath('status', 'aceita');
    $this->postJson('/api/orcamentos/aceitar/'.$id)->assertOk();
    $this->assertDatabaseCount('acordos', 1);
    $this->getJson('/api/orcamentos/redirect/'.$id.'?formato=json')->assertOk()->assertJsonStructure(['url']);
    $this->actingAs($this->prof->usuario)->postJson('/api/orcamentos/finalizar/'.$id)->assertOk()->assertJsonPath('status', 'concluida');
    $this->postJson('/api/orcamentos/finalizar/'.$id)->assertOk();
    $this->assertDatabaseCount('recibos', 1);
    $this->postJson('/api/avaliacoes', ['solicitacao_id' => $id, 'nota' => 4, 'texto' => 'Bom cliente', 'tags' => []])->assertOk()->assertJsonPath('avaliacaoDoPrestador.nota', 4);
    $this->actingAs($this->cliente)->postJson('/api/avaliacoes', ['solicitacao_id' => $id, 'nota' => 5, 'texto' => 'Bom serviço', 'tags' => []])->assertOk()->assertJsonPath('avaliacaoDoContratador.nota', 5);
    $this->postJson('/api/avaliacoes', ['solicitacao_id' => $id, 'nota' => 5])->assertStatus(409);
    $this->getJson('/api/avaliacoes/recebidas?como=contratador')->assertOk()->assertJsonCount(1)->assertJsonPath('0.nota', 4);
    $recibo = Recibo::query()->firstOrFail();
    $this->getJson('/api/recibos/'.$recibo->id)->assertOk()->assertJsonPath('solicitacao.id', $id);
    $this->actingAs(Usuario::factory()->create())->getJson('/api/recibos/'.$recibo->id)->assertForbidden();
    $this->getJson('/api/orcamentos/'.$id)->assertForbidden();
});

test('cancelamento e decisoes respeitam participantes e estado', function () {
    $id = criarPedidoIntegrado($this);
    $this->actingAs(Usuario::factory()->create())->putJson('/api/orcamentos/cancelar/'.$id)->assertForbidden();
    $this->actingAs($this->cliente)->postJson('/api/orcamentos/aceitar/'.$id)->assertUnprocessable();
    $this->getJson('/api/orcamentos/redirect/'.$id.'?formato=json')->assertUnprocessable();
    $this->putJson('/api/orcamentos/cancelar/'.$id)->assertOk()->assertJsonPath('status', 'cancelada');
    $this->actingAs($this->prof->usuario)->postJson('/api/orcamentos/nova-resposta', ['solicitacao_id' => $id, 'valor' => 100])->assertUnprocessable();
    $this->actingAs($this->cliente)->postJson('/api/avaliacoes', ['solicitacao_id' => $id, 'nota' => 5])->assertUnprocessable();
});

test('criacao impede servico nao oferecido e auto contratacao', function () {
    $this->actingAs($this->cliente)->postJson('/api/orcamentos/nova-solicitacao', ['prestador_id' => $this->prof->id, 'especialidade' => 'Inexistente', 'descricao' => 'Teste'])->assertUnprocessable();
    $this->actingAs($this->prof->usuario)->postJson('/api/orcamentos/nova-solicitacao', ['prestador_id' => $this->prof->id, 'especialidade' => $this->esp->nome, 'descricao' => 'Teste'])->assertUnprocessable();
    $this->assertDatabaseCount('prestadores_orcamentos', 0);
});

test('listagem sem papel combina enviadas e recebidas sem incluir solicitacoes de terceiros', function () {
    $recebida = criarPedidoIntegrado($this);
    $outroPrestador = Prestador::factory()->create();
    $enviada = PrestadorOrcamento::factory()->create([
        'solicitante_id' => $this->prof->usuario_id, 'prestador_id' => $outroPrestador->id,
    ]);
    PrestadorOrcamento::factory()->create(['prestador_id' => $outroPrestador->id]);

    $this->actingAs($this->prof->usuario)->getJson('/api/orcamentos')
        ->assertOk()->assertJsonCount(2)
        ->assertJsonPath('0.id', $enviada->id)->assertJsonPath('0.papel', 'contratador')
        ->assertJsonPath('1.id', $recebida)->assertJsonPath('1.papel', 'prestador');
    $this->getJson('/api/orcamentos?papel=contratador')->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $enviada->id);
    $this->getJson('/api/orcamentos?papel=prestador')->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $recebida);
});
