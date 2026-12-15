<?php

namespace App\Policies;

use App\Models\Orcamento\PrestadorOrcamento;
use App\Models\Usuario\Usuario;

class PrestadorOrcamentoPolicy
{
    public function responder(Usuario $usuario, PrestadorOrcamento $solicitacao): bool
    {
        return $solicitacao->usuarioPrestador?->id === $usuario->id;
    }

    public function decidir(Usuario $usuario, PrestadorOrcamento $solicitacao): bool
    {
        return $solicitacao->solicitante_id === $usuario->id;
    }

    public function view(Usuario $usuario, PrestadorOrcamento $solicitacao): bool
    {
        return $this->decidir($usuario, $solicitacao) || $this->responder($usuario, $solicitacao);
    }
}
