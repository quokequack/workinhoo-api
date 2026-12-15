<?php

use App\Http\Controllers\AvaliacaoController;
use App\Http\Controllers\Localizacao\BairroController;
use App\Http\Controllers\Localizacao\CidadeController;
use App\Http\Controllers\Orcamento\SolicitacaoOrcamentoController;
use App\Http\Controllers\Orcamento\ListaMinhasSolicitacoesController;
use App\Http\Controllers\Orcamento\ReciboController;
use App\Http\Controllers\Prestador\CategoriaServicoController;
use App\Http\Controllers\Prestador\EspecialidadeController;
use App\Http\Controllers\Prestador\MidiaPrestadorController;
use App\Http\Controllers\Prestador\PortfolioController;
use App\Http\Controllers\Prestador\PrestadorController;
use App\Http\Controllers\Prestador\TornaPrestadorController;
use App\Http\Controllers\SignupController;
use Illuminate\Support\Facades\Route;

Route::post('/signup', SignupController::class);

Route::get('cidades', [CidadeController::class, 'index']);
Route::get('bairros', [BairroController::class, 'index']);
Route::get('especialidades', [EspecialidadeController::class, 'index']);
Route::get('categorias-servicos', [CategoriaServicoController::class, 'index']);

Route::get('prestadores', [PrestadorController::class, 'index']);
Route::get('prestadores/top-10', [PrestadorController::class, 'top10']);
Route::get('prestadores/destaques', [PrestadorController::class, 'destaques']);
Route::get('prestadores/{prestador}', [PrestadorController::class, 'show'])->whereNumber('prestador');
Route::get('prestadores/{prestador}/foto', [MidiaPrestadorController::class, 'foto'])->whereNumber('prestador')->name('prestadores.foto');
Route::get('prestadores/{prestador}/portfolio/{portfolio:uuid}/midia', [MidiaPrestadorController::class, 'portfolio'])
    ->whereNumber('prestador')->whereUuid('portfolio')->name('prestadores.portfolio.midia');

Route::get('prestadores', [PrestadorController::class, 'index']);
Route::get('prestadores/top-10', [PrestadorController::class, 'top10']);
Route::get('prestadores/{prestador}', [PrestadorController::class, 'show'])->whereNumber('prestador');
Route::get('prestadores/{prestador}/foto', [MidiaPrestadorController::class, 'foto'])->whereNumber('prestador')->name('prestadores.foto');
Route::get('prestadores/{prestador}/portfolio/{portfolio:uuid}/midia', [MidiaPrestadorController::class, 'portfolio'])
    ->whereNumber('prestador')->whereUuid('portfolio')->name('prestadores.portfolio.midia');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('prestadores', TornaPrestadorController::class);
    Route::get('orcamentos/minhas-solicitacoes', ListaMinhasSolicitacoesController::class);
    Route::post('prestadores/{prestador}/avaliacoes', [AvaliacaoController::class, 'store']);

    Route::prefix('prestadores/{prestador}/portfolios')->group(function () {
        Route::get('/', [PortfolioController::class, 'index']);
        Route::post('/', [PortfolioController::class, 'store']);
    });

    Route::prefix('portfolios')->group(function () {
        Route::get('/{portfolio}', [PortfolioController::class, 'show'])->whereUuid('portfolio');
        Route::put('/{portfolio}', [PortfolioController::class, 'update']);
        Route::patch('/{portfolio}/foto', [PortfolioController::class, 'updateFoto']);
        Route::delete('/{portfolio}', [PortfolioController::class, 'destroy']);
    });

    // Recibos e Finalização
    Route::get('/recibos/{recibo}', [ReciboController::class, 'show']);
    Route::post('/acordos/{acordo}/finalizar', [ReciboController::class, 'store']);
});

Route::middleware('auth:sanctum')->prefix('orcamentos')->group(function () {
    Route::controller(SolicitacaoOrcamentoController::class)->group(function () {
        Route::post('/nova-solicitacao', 'novaSolicitacao');
        Route::post('/nova-resposta', 'novaResposta');
        Route::post('/aceitar/{idSolicitacao}', 'aceitaOrcamento');
        Route::put('/recusar/{idSolicitacao}', 'recusaOrcamento');
        Route::get('/redirect/{idSolicitacao}', 'redirecionaWhatsapp');
    });
});

Route::prefix('orcamentos')->group(function () {
    Route::controller(SolicitacaoOrcamentoController::class)->group(function () {
        Route::post('/nova-solicitacao', 'novaSolicitacao');
        Route::post('/nova-resposta', 'novaResposta');
        Route::post('/aceitar/{idSolicitacao}', 'aceitaOrcamento');
        Route::put('/recusar/{idSolicitacao}', 'recusaOrcamento');
        Route::get('/redirect/{idSolicitacao}', 'redirecionaWhatsapp');
    });
});
