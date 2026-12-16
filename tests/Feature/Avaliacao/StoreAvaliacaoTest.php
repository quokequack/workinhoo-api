<?php

use App\Models\Avaliacao\Avaliacao;
use App\Models\Avaliacao\AvaliacaoEstatistica;
use App\Models\Avaliacao\AvaliacaoMidia;
use App\Models\Orcamento\Acordo;
use App\Models\Orcamento\PrestadorOrcamento;
use App\Models\Prestador\Prestador;
use App\Models\Usuario\Usuario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('avaliacoes');
    $this->withHeaders([
        'Accept' => 'application/json',
        'Origin' => 'http://localhost',
    ]);

    $this->usuario = Usuario::factory()->create();
    $this->prestador = Prestador::factory()->create();
    $pedido = PrestadorOrcamento::factory()->create(['solicitante_id' => $this->usuario->id, 'prestador_id' => $this->prestador->id, 'aceito' => true]);
    Acordo::factory()->create(['orcamento_id' => $pedido->id, 'finalizado' => true]);
});

test('cria avaliacao, midias e estatistica para o prestador', function () {
    $response = $this->actingAs($this->usuario)
        ->post("/api/prestadores/{$this->prestador->id}/avaliacoes", [
            'nota' => 5,
            'comentario' => 'Excelente atendimento.',
            'midias' => [UploadedFile::fake()->image('servico.jpg')],
        ]);

    $response->assertCreated()
        ->assertJsonFragment(['nota' => 5])
        ->assertJsonFragment(['comentario' => 'Excelente atendimento.']);

    $avaliacao = Avaliacao::query()->first();

    expect($avaliacao)->not->toBeNull();

    $this->assertDatabaseHas('avaliacoes', [
        'id' => $avaliacao->id,
        'prestador_id' => $this->prestador->id,
        'usuario_id' => $this->usuario->id,
        'nota' => 5,
        'comentario' => 'Excelente atendimento.',
    ]);
    $this->assertDatabaseHas('avaliacoes_midias', [
        'avaliacao_id' => $avaliacao->id,
    ]);
    $this->assertDatabaseHas('avaliacoes_estatisticas', [
        'prestador_id' => $this->prestador->id,
        'qtd_avaliacoes' => 1,
    ]);
    Storage::disk('avaliacoes')->assertExists(AvaliacaoMidia::query()->first()->midia_path);
    $this->get($response->json('midias.0.midia_url'))->assertOk();
});

test('incrementa a estatistica sem criar outro registro', function () {
    $this->actingAs($this->usuario, 'sanctum')
        ->post("/api/prestadores/{$this->prestador->id}/avaliacoes", ['nota' => 4])
        ->assertCreated();

    $outroUsuario = Usuario::factory()->create();
    $pedido = PrestadorOrcamento::factory()->create(['solicitante_id' => $outroUsuario->id, 'prestador_id' => $this->prestador->id, 'aceito' => true]);
    Acordo::factory()->create(['orcamento_id' => $pedido->id, 'finalizado' => true]);

    $this->actingAs($outroUsuario, 'sanctum')
        ->post("/api/prestadores/{$this->prestador->id}/avaliacoes", ['nota' => 3])
        ->assertCreated();

    expect(AvaliacaoEstatistica::query()->where('prestador_id', $this->prestador->id)->count())->toBe(1);
    $this->assertDatabaseHas('avaliacoes_estatisticas', [
        'prestador_id' => $this->prestador->id,
        'qtd_avaliacoes' => 2,
    ]);
});

test('recusa nota fora do intervalo', function () {
    $this->actingAs($this->usuario)
        ->post("/api/prestadores/{$this->prestador->id}/avaliacoes", ['nota' => 6])
        ->assertUnprocessable();

    $this->assertDatabaseCount('avaliacoes', 0);
});

test('recusa avaliacao sem autenticacao', function () {
    $this->post("/api/prestadores/{$this->prestador->id}/avaliacoes", ['nota' => 5])
        ->assertUnauthorized();
});

test('rota legada nao permite avaliar sem servico concluido', function () {
    $this->actingAs(Usuario::factory()->create())->postJson('/api/prestadores/'.$this->prestador->id.'/avaliacoes', ['nota' => 5])->assertUnprocessable();
});

test('rota legada nao permite repetir avaliacao', function () {
    $this->actingAs($this->usuario)->postJson('/api/prestadores/'.$this->prestador->id.'/avaliacoes', ['nota' => 5])->assertCreated();
    $this->postJson('/api/prestadores/'.$this->prestador->id.'/avaliacoes', ['nota' => 5])->assertUnprocessable();
    $this->assertDatabaseCount('avaliacoes', 1);
});
