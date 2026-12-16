<?php

namespace App\Http\Controllers\Localizacao;

use App\Actions\Localizacao\ResolveLocalizacaoBusca;
use App\Models\Localizacao\Bairro;
use Illuminate\Http\Request;

class BairroProximoController
{
    public function __invoke(Request $request, ResolveLocalizacaoBusca $resolver): array
    {
        $dados = $request->validate(['latitude' => 'required|numeric|between:-90,90', 'longitude' => 'required|numeric|between:-180,180']);
        $local = $resolver->executa($dados);
        $bairro = Bairro::query()->with('cidade')->findOrFail($local['bairro_id']);

        return ['id' => $bairro->id, 'nome' => $bairro->nome, 'cidadeId' => $bairro->cidade_id, 'cidade' => $bairro->cidade->nome];
    }
}
