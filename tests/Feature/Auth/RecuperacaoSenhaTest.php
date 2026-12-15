<?php

use App\Mail\RecuperarSenhaMailable;
use App\Mail\VerificarEmailMailable;
use App\Models\Usuario\Usuario;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    $this->usuario = Usuario::factory()->create(['password' => 'senha-original']);
});

test('nao altera a senha apenas solicitando um codigo', function () {
    $this->postJson('/recuperar-senha/enviar-codigo', ['email' => $this->usuario->email])->assertOk();

    $this->postJson('/recuperar-senha/alterar', ['senha' => 'nova-senha'])
        ->assertUnprocessable();

    expect(Hash::check('senha-original', $this->usuario->fresh()->password))->toBeTrue();
});

test('altera a senha depois de validar o codigo e impede reutilizacao', function () {
    $this->postJson('/recuperar-senha/enviar-codigo', ['email' => $this->usuario->email])->assertOk();
    $codigo = Mail::queued(RecuperarSenhaMailable::class)->last()->codigo;
    $this->postJson('/recuperar-senha/validar', ['codigo' => $codigo])->assertOk();
    $sessaoValidada = session()->all();

    $this->postJson('/recuperar-senha/alterar', ['senha' => 'nova-senha'])->assertOk();

    expect(Hash::check('nova-senha', $this->usuario->fresh()->password))->toBeTrue();
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $this->usuario->email]);

    $this->withSession($sessaoValidada)
        ->postJson('/recuperar-senha/alterar', ['senha' => 'senha-reutilizada'])
        ->assertUnprocessable();

    expect(Hash::check('nova-senha', $this->usuario->fresh()->password))->toBeTrue();
});

test('codigo incorreto nao autoriza alterar a senha', function () {
    $this->postJson('/recuperar-senha/enviar-codigo', ['email' => $this->usuario->email])->assertOk();
    $codigo = Mail::queued(RecuperarSenhaMailable::class)->last()->codigo;
    $invalido = $codigo === '00000000' ? 'ffffffff' : '00000000';

    $this->postJson('/recuperar-senha/validar', ['codigo' => $invalido])->assertUnprocessable();
    $this->postJson('/recuperar-senha/alterar', ['senha' => 'nova-senha'])->assertUnprocessable();

    expect(Hash::check('senha-original', $this->usuario->fresh()->password))->toBeTrue();
});

test('autorizacao para alterar a senha expira junto com o codigo', function () {
    $this->postJson('/recuperar-senha/enviar-codigo', ['email' => $this->usuario->email])->assertOk();
    $codigo = Mail::queued(RecuperarSenhaMailable::class)->last()->codigo;
    $this->postJson('/recuperar-senha/validar', ['codigo' => $codigo])->assertOk();

    $this->travel(16)->minutes();

    $this->postJson('/recuperar-senha/alterar', ['senha' => 'nova-senha'])->assertUnprocessable();
    expect(Hash::check('senha-original', $this->usuario->fresh()->password))->toBeTrue();
});

test('reenviar codigo invalida uma autorizacao anterior mesmo em outra sessao', function () {
    $this->postJson('/recuperar-senha/enviar-codigo', ['email' => $this->usuario->email])->assertOk();
    $codigo = Mail::queued(RecuperarSenhaMailable::class)->last()->codigo;
    $this->postJson('/recuperar-senha/validar', ['codigo' => $codigo])->assertOk();
    $sessaoValidada = session()->all();

    $this->postJson('/recuperar-senha/enviar-codigo', ['email' => $this->usuario->email])->assertOk();
    $this->withSession($sessaoValidada)
        ->postJson('/recuperar-senha/alterar', ['senha' => 'nova-senha'])
        ->assertUnprocessable();

    expect(Hash::check('senha-original', $this->usuario->fresh()->password))->toBeTrue();
});

test('codigo valido em outra sessao nao autoriza esta sessao', function () {
    $this->postJson('/recuperar-senha/enviar-codigo', ['email' => $this->usuario->email])->assertOk();
    $sessaoNaoValidada = session()->all();
    $codigo = Mail::queued(RecuperarSenhaMailable::class)->last()->codigo;
    $this->postJson('/recuperar-senha/validar', ['codigo' => $codigo])->assertOk();

    $this->flushSession()->withSession($sessaoNaoValidada)
        ->postJson('/recuperar-senha/alterar', ['senha' => 'nova-senha'])
        ->assertUnprocessable();
});

test('solicitar verificacao de email nao autoriza recuperar senha', function () {
    $this->postJson('/api/auth/email/verificacao', ['email' => $this->usuario->email])->assertOk();
    $codigo = Mail::queued(VerificarEmailMailable::class)->last()->codigo;
    $this->postJson('/api/auth/email/verificar', ['codigo' => $codigo])->assertOk();

    $this->postJson('/recuperar-senha/alterar', ['senha' => 'nova-senha'])->assertUnprocessable();
    expect(Hash::check('senha-original', $this->usuario->fresh()->password))->toBeTrue();
});

test('codigo expirado nao permite validar nem alterar a senha', function () {
    $this->postJson('/recuperar-senha/enviar-codigo', ['email' => $this->usuario->email])->assertOk();
    $codigo = Mail::queued(RecuperarSenhaMailable::class)->last()->codigo;
    $this->travel(16)->minutes();

    $this->postJson('/recuperar-senha/validar', ['codigo' => $codigo])->assertUnprocessable();
    $this->postJson('/recuperar-senha/alterar', ['senha' => 'nova-senha'])->assertUnprocessable();
    expect(Hash::check('senha-original', $this->usuario->fresh()->password))->toBeTrue();
});

test('solicitar codigo para outra conta exige nova validacao', function () {
    $outroUsuario = Usuario::factory()->create(['password' => 'outra-senha']);
    $this->postJson('/recuperar-senha/enviar-codigo', ['email' => $this->usuario->email])->assertOk();
    $codigo = Mail::queued(RecuperarSenhaMailable::class)->last()->codigo;
    $this->postJson('/recuperar-senha/validar', ['codigo' => $codigo])->assertOk();

    $this->postJson('/recuperar-senha/enviar-codigo', ['email' => $outroUsuario->email])->assertOk();
    $this->postJson('/recuperar-senha/alterar', ['senha' => 'nova-senha'])->assertUnprocessable();

    expect(Hash::check('outra-senha', $outroUsuario->fresh()->password))->toBeTrue();
    expect(Hash::check('senha-original', $this->usuario->fresh()->password))->toBeTrue();
});
