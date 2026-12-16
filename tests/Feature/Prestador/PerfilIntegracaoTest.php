<?php

use App\Models\Localizacao\Bairro;
use App\Models\Prestador\Especialidade;
use App\Models\Prestador\Prestador;
use App\Models\Usuario\Usuario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

test('configuracoes exigem sessao e alteram somente a conta autenticada', function () {
    $this->putJson('/api/perfil/usuario', ['nome' => 'Outra', 'contato' => '123'])->assertUnauthorized();
    $usuario = Usuario::factory()->create();
    $outro = Usuario::factory()->create();
    $this->actingAs($usuario)->putJson('/api/perfil/usuario', ['nome' => 'Nome atualizado', 'contato' => '82999999999', 'usuario_id' => $outro->id])->assertOk()->assertJsonPath('nome', 'Nome atualizado');
    expect($outro->fresh()->nome)->toBe($outro->nome);
    $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('contato', '82999999999')->assertJsonStructure(['foto', 'prestador_id', 'email_verificado', 'criado_em']);
});
test('alteracao de email respeita unicidade e reinicia verificacao', function () {
    $usuario = Usuario::factory()->create(['email_verified_at' => now()]);
    $outro = Usuario::factory()->create();
    $this->actingAs($usuario)->putJson('/api/perfil/email', ['email' => $outro->email])->assertUnprocessable();
    $this->putJson('/api/perfil/email', ['email' => 'novo@example.test'])->assertOk()->assertJsonPath('email', 'novo@example.test')->assertJsonPath('email_verificado', false);
});
test('senha atual protege troca e exclusao da conta', function () {
    $usuario = Usuario::factory()->create();
    $this->actingAs($usuario);
    $this->putJson('/api/perfil/senha', ['senha_atual' => 'errada', 'senha' => 'NovaSenha123'])->assertUnprocessable();
    $this->putJson('/api/perfil/senha', ['senha_atual' => 'password', 'senha' => 'NovaSenha123'])->assertNoContent();
    expect(Hash::check('NovaSenha123', $usuario->fresh()->password))->toBeTrue();
    $this->deleteJson('/api/perfil', ['senha' => 'errada'])->assertUnprocessable();
    $this->deleteJson('/api/perfil', ['senha' => 'NovaSenha123'])->assertNoContent();
    expect($usuario->fresh()->excluido_em)->not->toBeNull();
    $this->postJson('/api/auth/login', ['credencial' => $usuario->email, 'senha' => 'NovaSenha123'])->assertUnprocessable();
});
test('foto da conta e servida por url sem publicar caminho interno', function () {
    Storage::fake('avatars');
    $usuario = Usuario::factory()->create();
    $response = $this->actingAs($usuario)->postJson('/api/perfil/foto', ['foto' => UploadedFile::fake()->image('foto.jpg')])->assertOk()->assertJsonMissingPath('path_foto');
    $this->get($response->json('foto'))->assertOk();
});
test('servicos profissionais persistem precos e mantem vinculos legados', function () {
    $prestador = Prestador::factory()->create();
    $especialidade = Especialidade::factory()->create();
    $this->actingAs($prestador->usuario)->putJson('/api/perfil/prestador/servicos', [
        'especialidades' => [['id' => $especialidade->id, 'precoBase' => 80, 'servicos' => [['nome' => 'Instalação', 'preco' => 120]]]],
        'precosReferencia' => ['hora' => 80, 'diaria' => null, 'quinzena' => null, 'mes' => null], 'formasPagamento' => ['Pix'], 'extras' => [['nome' => 'Deslocamento', 'preco' => 20]],
    ])->assertOk()->assertJsonPath('especialidades.0.preco_base', 80)->assertJsonPath('especialidades.0.servicos.0', 'Instalação')->assertJsonPath('especialidades.0.servicos_detalhados.0.preco', 120)->assertJsonPath('precos_referencia.hora', 80);
    $this->getJson('/api/perfil/prestador')->assertOk()->assertJsonPath('formas_pagamento.0', 'Pix');
    $this->getJson('/api/prestadores/'.$prestador->id)->assertOk()->assertJsonMissingPath('contato');
});
test('perfil profissional rejeita bairros fora da cidade e precos negativos', function () {
    $prestador = Prestador::factory()->create();
    $bairro = Bairro::factory()->create();
    $this->actingAs($prestador->usuario)->putJson('/api/perfil/prestador', ['descricao' => 'Atualizada', 'cidade_id' => $prestador->cidade_id, 'atende_cidade_toda' => false, 'bairros' => [$bairro->id]])->assertUnprocessable();
    $this->putJson('/api/perfil/prestador/servicos', ['especialidades' => [], 'precosReferencia' => ['hora' => -1], 'formasPagamento' => [], 'extras' => []])->assertUnprocessable();
});
test('busca ordena por avaliacoes nota e preco e filtra contas excluidas', function () {
    $especialidade = Especialidade::factory()->create();
    $barato = Prestador::factory()->create();
    $caro = Prestador::factory()->create();
    $barato->especialidades()->attach($especialidade, ['preco_base' => 20]);
    $caro->especialidades()->attach($especialidade, ['preco_base' => 80]);
    $this->getJson('/api/prestadores?ordem=preco')->assertOk()->assertJsonPath('data.0.id', $barato->id);
    $barato->usuario->update(['excluido_em' => now()]);
    $this->getJson('/api/prestadores')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $caro->id);
    $this->getJson('/api/prestadores/'.$barato->id)->assertNotFound();
});
