<?php

use App\Http\Controllers\AvaliacaoController;
use App\Http\Controllers\AvaliacaoMidiaController;
use App\Http\Controllers\AvaliacaoServicoController;
use App\Http\Controllers\Localizacao\BairroController;
use App\Http\Controllers\Localizacao\BairroProximoController;
use App\Http\Controllers\Localizacao\CidadeController;
use App\Http\Controllers\NotificacaoController;
use App\Http\Controllers\Orcamento\IntegracaoOrcamentoController;
use App\Http\Controllers\Orcamento\ListaMinhasSolicitacoesController;
use App\Http\Controllers\Orcamento\ReciboController;
use App\Http\Controllers\Perfil\PerfilController;
use App\Http\Controllers\Perfil\UsuarioFotoController;
use App\Http\Controllers\Prestador\CategoriaServicoController;
use App\Http\Controllers\Prestador\EspecialidadeController;
use App\Http\Controllers\Prestador\MidiaPrestadorController;
use App\Http\Controllers\Prestador\PortfolioController;
use App\Http\Controllers\Prestador\PrestadorController;
use App\Http\Controllers\Prestador\TornaPrestadorController;
use App\Http\Controllers\SignupController;
use Illuminate\Support\Facades\Route;

Route::post('/signup', SignupController::class);

Route::get('avaliacoes/{avaliacao}/midias/{midia}', AvaliacaoMidiaController::class)->whereNumber(['avaliacao', 'midia'])->name('avaliacoes.midias');

Route::get('cidades', [CidadeController::class, 'index']);
Route::get('bairros', [BairroController::class, 'index']);
Route::get('bairros/proximo', BairroProximoController::class);
Route::get('usuarios/{usuario}/foto', UsuarioFotoController::class)->whereNumber('usuario')->name('usuarios.foto');
Route::get('especialidades', [EspecialidadeController::class, 'index']);
Route::get('categorias-servicos', [CategoriaServicoController::class, 'index']);

Route::get('prestadores', [PrestadorController::class, 'index']);
Route::get('prestadores/top-10', [PrestadorController::class, 'top10']);
Route::get('prestadores/destaques', [PrestadorController::class, 'destaques']);
Route::get('prestadores/{prestador}', [PrestadorController::class, 'show'])->whereNumber('prestador');
Route::get('prestadores/{prestador}/foto', [MidiaPrestadorController::class, 'foto'])->whereNumber('prestador')->name('prestadores.foto');
Route::get('prestadores/{prestador}/portfolio/{portfolio:uuid}/midia', [MidiaPrestadorController::class, 'portfolio'])
    ->whereNumber('prestador')->whereUuid('portfolio')->name('prestadores.portfolio.midia');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('prestadores', TornaPrestadorController::class);
    Route::get('orcamentos/minhas-solicitacoes', ListaMinhasSolicitacoesController::class);
    Route::post('prestadores/{prestador}/avaliacoes', [AvaliacaoController::class, 'store']);
    Route::post('avaliacoes', [AvaliacaoServicoController::class, 'store']);
    Route::get('avaliacoes/recebidas', [AvaliacaoServicoController::class, 'recebidas']);
    Route::get('prestadores/{prestador}/avaliacao-pendente', [AvaliacaoServicoController::class, 'pendente'])->whereNumber('prestador');
    Route::get('notificacoes', [NotificacaoController::class, 'index']);
    Route::put('notificacoes/lidas', [NotificacaoController::class, 'lidas']);

    Route::prefix('perfil')->controller(PerfilController::class)->group(function () {
        Route::get('prestador', 'prestador');
        Route::get('resumo', 'resumo');
        Route::put('usuario', 'usuario');
        Route::put('email', 'email');
        Route::post('foto', 'foto');
        Route::put('senha', 'senha');
        Route::put('prestador', 'profissional');
        Route::put('prestador/servicos', 'servicos');
        Route::delete('/', 'excluir');
    });

    Route::prefix('prestadores/{prestador}/portfolios')->group(function () {
        Route::get('/', [PortfolioController::class, 'index']);
        Route::post('/', [PortfolioController::class, 'store']);
    });

    Route::prefix('portfolios')->group(function () {
        Route::get('/{portfolio}', [PortfolioController::class, 'show'])->whereUuid('portfolio');
        Route::put('/{portfolio}', [PortfolioController::class, 'update']);
        Route::patch('/{portfolio}/foto', [PortfolioController::class, 'updateFoto']);
        Route::delete('/{portfolio}/foto', [PortfolioController::class, 'destroyFoto']);
        Route::delete('/{portfolio}', [PortfolioController::class, 'destroy']);
    });

    // Recibos e Finalização
    Route::get('/recibos/{recibo}', [ReciboController::class, 'show']);
    Route::post('/acordos/{acordo}/finalizar', [ReciboController::class, 'store']);
});

Route::middleware('auth:sanctum')->prefix('orcamentos')->group(function () {
    Route::controller(IntegracaoOrcamentoController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('/{solicitacao}', 'show')->whereNumber('solicitacao');
        Route::get('/{solicitacao}/anexos/{indice}', 'anexo')->whereNumber(['solicitacao', 'indice']);
        Route::post('/nova-solicitacao', 'criar');
        Route::post('/nova-resposta', 'responder');
        Route::post('/aceitar/{idSolicitacao}', 'aceitar');
        Route::put('/recusar/{idSolicitacao}', 'recusar');
        Route::put('/cancelar/{idSolicitacao}', 'cancelar');
        Route::post('/finalizar/{idSolicitacao}', 'finalizar');
        Route::get('/redirect/{idSolicitacao}', 'whatsapp');
    });
});
