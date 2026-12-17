<?php

use App\Support\Storage\RegistraFalhaDeEscrita;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use League\Flysystem\UnableToWriteFile;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // O grupo API stateful repetiria a sessão e a criptografia de cookies do grupo web.
            Route::middleware('web')
                ->prefix('api')
                ->group(base_path('routes/auth.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->redirectGuestsTo(null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (UnableToWriteFile $exception) {
            app(RegistraFalhaDeEscrita::class)->executa($exception, request());
        })->stop();

        $exceptions->render(function (UnableToWriteFile $exception, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Não foi possível salvar o arquivo. Tente novamente mais tarde.'], 503);
            }
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Não autenticado.'], 401);
            }
        });
    })->create();
