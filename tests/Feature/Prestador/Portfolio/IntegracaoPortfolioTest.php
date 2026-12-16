<?php

use App\Models\Prestador\Portfolio;
use App\Models\Prestador\Prestador;
use App\Models\Usuario\Usuario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('portfolios');
    $this->profissional = Prestador::factory()->create();
});

test('terceiros nao podem criar nem alterar portfolio alheio', function () {
    $this->actingAs(Usuario::factory()->create())->postJson('/api/prestadores/'.$this->profissional->id.'/portfolios', [
        'descricao' => 'Indevido', 'midia' => UploadedFile::fake()->image('foto.png'),
    ])->assertForbidden();
    $this->assertDatabaseCount('portfolios_prestadores', 0);
    $portfolio = Portfolio::factory()->create(['prestador_id' => $this->profissional->id]);
    $this->deleteJson('/api/portfolios/'.$portfolio->uuid.'/foto')->assertForbidden();
});

test('portfolio integra metadados uuid midia publica remocao e reposicao de foto', function () {
    $item = $this->actingAs($this->profissional->usuario)->postJson('/api/prestadores/'.$this->profissional->id.'/portfolios', [
        'descricao' => 'Instalação de quadro', 'titulo' => 'Quadro elétrico', 'categorias' => ['Elétrica'],
        'midia' => UploadedFile::fake()->image('foto.png'),
    ])->assertCreated()->assertJsonPath('titulo', 'Quadro elétrico')->assertJsonPath('categorias.0', 'Elétrica')->json();
    $uuid = $item['uuid'];
    $this->getJson('/api/portfolios/'.$uuid)->assertOk()->assertJsonPath('uuid', $uuid);
    $this->get($item['midia_url'])->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->putJson('/api/portfolios/'.$uuid, ['descricao' => 'Finalizado', 'titulo' => 'Novo título', 'categorias' => []])
        ->assertOk()->assertJsonPath('titulo', 'Novo título')->assertJsonPath('categorias', []);
    $path = Portfolio::query()->where('uuid', $uuid)->sole()->midia_path;
    $this->deleteJson('/api/portfolios/'.$uuid.'/foto')->assertOk()->assertJsonPath('midia_url', null);
    Storage::disk('portfolios')->assertMissing($path);
    $this->patchJson('/api/portfolios/'.$uuid.'/foto', ['midia' => UploadedFile::fake()->image('nova.jpg')])
        ->assertOk()->assertJsonPath('uuid', $uuid);
    $this->get($item['midia_url'])->assertOk();
    $this->deleteJson('/api/portfolios/'.$uuid)->assertNoContent();
    $this->getJson('/api/portfolios/'.$uuid)->assertNotFound();
});
