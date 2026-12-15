<?php

use App\Models\Avaliacao\Avaliacao;
use App\Models\Prestador\Prestador;
use App\Models\Usuario\Usuario;

test('calcula a média das avaliações do prestador', function () {
    $prestador = Prestador::factory()->create();
    $avaliadores = Usuario::factory()->count(2)->create();

    Avaliacao::query()->create([
        'prestador_id' => $prestador->id,
        'usuario_id' => $avaliadores[0]->id,
        'nota' => 5,
    ]);
    Avaliacao::query()->create([
        'prestador_id' => $prestador->id,
        'usuario_id' => $avaliadores[1]->id,
        'nota' => 4,
    ]);
    expect($prestador->mediaAvaliacoes())->toBe(4.5);
});

test('retorna zero quando o prestador não possui avaliações', function () {
    $prestador = Prestador::factory()->create();

    expect($prestador->mediaAvaliacoes())->toBe(0.0);
});
