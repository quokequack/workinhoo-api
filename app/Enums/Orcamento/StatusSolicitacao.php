<?php

namespace App\Enums\Orcamento;

use App\Models\Orcamento\PrestadorOrcamento;

enum StatusSolicitacao: string
{
    case AguardandoResposta = 'aguardando_resposta';
    case Respondida = 'respondida';
    case Aceita = 'aceita';
    case Recusada = 'recusada';
    case Concluida = 'concluida';
    case Cancelada = 'cancelada';

    public static function daSolicitacao(PrestadorOrcamento $solicitacao): self
    {
        if ($solicitacao->cancelado_em) {
            return self::Cancelada;
        }
        if ($solicitacao->acordo?->finalizado) {
            return self::Concluida;
        }

        if ($solicitacao->aceito === true) {
            return self::Aceita;
        }

        if ($solicitacao->aceito === false) {
            return self::Recusada;
        }

        $possuiResposta = $solicitacao->valor !== null || $solicitacao->observacao_prestador !== null;
        if ($possuiResposta) {
            return self::Respondida;
        }

        return self::AguardandoResposta;
    }

    public function rotulo(): string
    {
        return match ($this) {
            self::AguardandoResposta => 'Aguardando resposta',
            self::Respondida => 'Orçamento recebido',
            self::Aceita => 'Orçamento aceito',
            self::Recusada => 'Orçamento recusado',
            self::Concluida => 'Serviço concluído',
            self::Cancelada => 'Solicitação cancelada',
        };
    }
}
