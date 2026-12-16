<?php

use App\Models\Orcamento\PrestadorOrcamento;
use App\Models\Prestador\Especialidade;
use App\Models\Prestador\Prestador;
use App\Models\Usuario\Usuario;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    $this->solicitante = Usuario::factory()->create();
    $this->prestador = Prestador::factory()->create();
    $this->especialidade = Especialidade::factory()->create();
    $this->prestador->especialidades()->attach($this->especialidade);
    $this->solicitacao = PrestadorOrcamento::query()->create([
        'solicitante_id' => $this->solicitante->id,
        'prestador_id' => $this->prestador->id,
        'especialidade_prestador_id' => $this->especialidade->id,
        'descricao' => 'Pintar a sala',
        'valor' => 250,
    ]);
});

test('rotas de orcamento exigem autenticacao', function (string $metodo, string $rota) {
    $this->json($metodo, '/api/orcamentos/'.$rota, [
        'prestador_id' => $this->prestador->id,
        'especialidade_prestador_id' => $this->especialidade->id,
        'descricao' => 'Solicitacao indevida',
        'solicitacao_id' => $this->solicitacao->id,
        'valor' => 999,
    ])->assertUnauthorized();

    $this->assertDatabaseCount('prestadores_orcamentos', 1);
    $this->assertDatabaseCount('acordos', 0);
    expect((float) $this->solicitacao->fresh()->valor)->toBe(250.0);
    expect($this->solicitacao->fresh()->aceito)->toBeNull();
    Mail::assertNothingQueued();
})->with([
    ['POST', 'nova-solicitacao'],
    ['POST', 'nova-resposta'],
    ['POST', 'aceitar/1'],
    ['PUT', 'recusar/1'],
    ['GET', 'redirect/1'],
]);

test('terceiros nao podem alterar orcamentos nem consultar o contato', function (string $metodo, string $rota) {
    $terceiro = Usuario::factory()->create();

    $this->actingAs($terceiro)->json($metodo, '/api/orcamentos/'.$rota, [
        'solicitacao_id' => $this->solicitacao->id,
        'valor' => 999,
    ])->assertForbidden();

    expect((float) $this->solicitacao->fresh()->valor)->toBe(250.0);
    expect($this->solicitacao->fresh()->aceito)->toBeNull();
    $this->assertDatabaseCount('acordos', 0);
    Mail::assertNothingQueued();
})->with([
    ['POST', 'nova-resposta'],
    ['POST', 'aceitar/1'],
    ['PUT', 'recusar/1'],
    ['GET', 'redirect/1'],
]);

test('solicitante nao pode responder como prestador', function () {
    $this->actingAs($this->solicitante)->postJson('/api/orcamentos/nova-resposta', [
        'solicitacao_id' => $this->solicitacao->id,
        'valor' => 999,
    ])->assertForbidden();

    expect((float) $this->solicitacao->fresh()->valor)->toBe(250.0);
});

test('prestador nao pode decidir pelo solicitante', function (string $metodo, string $rota) {
    $this->actingAs($this->prestador->usuario)
        ->json($metodo, '/api/orcamentos/'.$rota)
        ->assertForbidden();

    expect($this->solicitacao->fresh()->aceito)->toBeNull();
    $this->assertDatabaseCount('acordos', 0);
})->with([
    ['POST', 'aceitar/1'],
    ['PUT', 'recusar/1'],
]);

test('prestador responsavel pode responder ao orcamento', function () {
    $this->actingAs($this->prestador->usuario)->postJson('/api/orcamentos/nova-resposta', [
        'solicitacao_id' => $this->solicitacao->id,
        'valor' => 350,
    ])->assertOk();

    expect((float) $this->solicitacao->fresh()->valor)->toBe(350.0);
});

test('solicitante pode aceitar o proprio orcamento', function () {
    $this->actingAs($this->solicitante)
        ->postJson('/api/orcamentos/aceitar/'.$this->solicitacao->id)
        ->assertOk();

    $this->assertDatabaseHas('acordos', ['orcamento_id' => $this->solicitacao->id]);
});

test('solicitante pode recusar o proprio orcamento', function () {
    $this->actingAs($this->solicitante)
        ->putJson('/api/orcamentos/recusar/'.$this->solicitacao->id)
        ->assertOk();

    $this->assertDatabaseHas('prestadores_orcamentos', ['id' => $this->solicitacao->id, 'aceito' => false]);
});

test('participantes podem consultar o contato do orcamento', function (string $participante) {
    $this->solicitacao->update(['aceito' => true]);
    $usuario = $participante === 'solicitante' ? $this->solicitante : $this->prestador->usuario;
    $this->actingAs($usuario)
        ->getJson('/api/orcamentos/redirect/'.$this->solicitacao->id)
        ->assertRedirect();
})->with(['solicitante', 'prestador']);

test('solicitacao usa o usuario autenticado e ignora solicitante enviado pelo cliente', function () {
    $this->actingAs($this->solicitante)->postJson('/api/orcamentos/nova-solicitacao', [
        'solicitante_id' => $this->prestador->usuario_id,
        'prestador_id' => $this->prestador->id,
        'especialidade_prestador_id' => $this->especialidade->id,
        'descricao' => 'Solicitacao autenticada',
    ])->assertOk();

    $this->assertDatabaseHas('prestadores_orcamentos', [
        'descricao' => 'Solicitacao autenticada',
        'solicitante_id' => $this->solicitante->id,
    ]);
});
