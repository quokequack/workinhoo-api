<?php

use Illuminate\Support\Facades\Route;

test('respostas de erro da API mantem CORS para o frontend de producao', function () {
    Route::get('/api/teste-cors-erro', function () {
        throw new RuntimeException('erro simulado');
    });

    $this->withHeaders([
        'Accept' => 'application/json',
        'Origin' => 'https://workinhoo.com.br',
    ])->get('/api/teste-cors-erro')
        ->assertInternalServerError()
        ->assertHeader('Access-Control-Allow-Origin', 'https://workinhoo.com.br')
        ->assertHeader('Access-Control-Allow-Credentials', 'true');
});
